<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSavedSearchRequest;
use App\Http\Resources\SavedSearchResource;
use App\Models\SavedSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class SavedSearchController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return SavedSearchResource::collection(
            $request->user()->savedSearches()->latest()->paginate($request->integer('per_page', 20)),
        );
    }

    public function store(StoreSavedSearchRequest $request): JsonResponse
    {
        $savedSearch = $request->user()->savedSearches()->create([
            'name' => $request->string('name'),
            'criteria' => $request->input('criteria', []),
            'alerts_enabled' => $request->boolean('alerts_enabled', true),
        ]);

        return (new SavedSearchResource($savedSearch))->response()->setStatusCode(201);
    }

    public function destroy(Request $request, SavedSearch $savedSearch): JsonResponse
    {
        abort_unless($savedSearch->user_id === $request->user()->id, Response::HTTP_FORBIDDEN);
        $savedSearch->delete();

        return response()->json(['message' => 'Recherche supprimée.']);
    }
}
