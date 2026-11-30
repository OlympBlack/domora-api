<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRecommendationRequest;
use App\Http\Resources\RecommendationResource;
use App\Models\Recommendation;
use App\Services\PlatformService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RecommendationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return RecommendationResource::collection(
            $request->user()->recommendations()->latest()->paginate($request->integer('per_page', 20)),
        );
    }

    public function store(StoreRecommendationRequest $request, PlatformService $platform): JsonResponse
    {
        $recommendation = Recommendation::create([
            'recommender_id' => $request->user()->id,
            ...$request->safe()->only(['name', 'email', 'phone', 'description']),
            'status' => 'pending',
        ]);

        $platform->notifyAdmins(
            'recommendation.pending',
            'Nouvelle recommandation d\'annonceur',
            $recommendation->name.' a été recommandé par '.$request->user()->name.'.',
            ['recommendation_id' => $recommendation->id],
        );

        return (new RecommendationResource($recommendation))->response()->setStatusCode(201);
    }

    public function adminIndex(Request $request): AnonymousResourceCollection
    {
        return RecommendationResource::collection(
            Recommendation::query()->with('recommender:id,name')->latest()->paginate($request->integer('per_page', 20)),
        );
    }

    public function update(Request $request, Recommendation $recommendation, PlatformService $platform): RecommendationResource
    {
        $validated = $request->validate(['status' => ['required', Rule::in(['invited', 'rejected'])]]);
        $data = ['status' => $validated['status']];

        if ($validated['status'] === 'invited') {
            $token = Str::random(64);
            $data += [
                'invitation_token' => $token,
                'invited_at' => now(),
                'expires_at' => now()->addDays((int) $platform->setting('invitation_validity_days', '30')),
            ];

            $link = url('/register?invitation='.$token);
            Mail::raw('Vous êtes invité à publier votre bien sur Domora : '.$link, function ($message) use ($recommendation): void {
                $message->to($recommendation->email)->subject('Invitation à rejoindre Domora');
            });
        }

        $recommendation->update($data);
        $platform->audit(auth()->user(), 'recommendation.updated', Recommendation::class, $recommendation->id, $data);

        return new RecommendationResource($recommendation);
    }
}
