<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BecomeProRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use App\Services\ImageOptimizer;
use App\Services\PlatformService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function register(RegisterRequest $request, ImageOptimizer $images, PlatformService $platform): JsonResponse
    {
        $user = DB::transaction(function () use ($request, $images, $platform): User {
            $user = User::create([
                'name' => $request->string('name')->toString(),
                'email' => $request->string('email')->toString(),
                'password' => $request->string('password')->toString(),
                'phone' => $request->string('phone')->toString(),
                'partner_type' => $request->string('partner_type')->toString(),
                'company_name' => $request->string('company_name')->toString() ?: null,
                'registration_number' => $request->string('registration_number')->toString() ?: null,
                'professional_status' => $request->input('partner_type') === 'professional' ? 'pending' : 'none',
                'show_phone' => $request->boolean('show_phone', true),
                'show_email' => $request->boolean('show_email'),
                'consent_gcu_at' => now(),
                'email_verification_token' => Str::random(64),
            ]);

            $roleSlug = $request->input('partner_type') === 'professional' ? 'professional' : 'individual';
            $user->roles()->attach(Role::where('slug', $roleSlug)->firstOrFail());

            if ($request->hasFile('professional_document')) {
                $user->update([
                    'professional_document_path' => $images->storeDocument($request->file('professional_document'), 'documents/professional'),
                ]);
            }

            $platform->notify(
                $user,
                'account.created',
                'Bienvenue sur Domora',
                'Votre compte a été créé. Confirmez votre adresse e-mail pour activer votre espace.',
            );

            return $user;
        });

        $link = url('/api/v1/email/verify?token='.(string) $user->email_verification_token);
        Mail::raw('Confirmez votre adresse e-mail : '.$link, function ($message) use ($user): void {
            $message->to($user->email)->subject('Vérification de votre adresse e-mail Domora');
        });

        $payload = [
            'message' => 'Compte créé. Consultez votre boîte mail pour activer votre compte.',
            'user' => new UserResource($user->load('roles')),
        ];

        if (! app()->isProduction()) {
            $payload['verification_token'] = $user->email_verification_token;
            $payload['verification_url'] = $link;
        }

        return response()->json($payload, 201);
    }

    public function verifyEmail(Request $request): JsonResponse
    {
        $validated = $request->validate(['token' => ['required', 'string']]);
        $user = User::where('email_verification_token', $validated['token'])->firstOrFail();
        $user->forceFill([
            'email_verified_at' => now(),
            'email_verification_token' => null,
        ])->save();

        return response()->json(['message' => 'Adresse e-mail vérifiée. Vous pouvez vous connecter.']);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->string('email')->toString())->first();

        if ($user === null || ! Hash::check($request->string('password')->toString(), $user->password)) {
            return response()->json(['message' => 'Identifiants incorrects.'], 401);
        }

        if ($user->account_status !== 'active' || $user->trashed()) {
            return response()->json(['message' => 'Ce compte est suspendu ou supprimé.'], 403);
        }

        if ($user->email_verified_at === null) {
            return response()->json(['message' => 'Vérifiez votre adresse e-mail avant de vous connecter.'], 403);
        }

        return response()->json([
            'token' => $user->createToken('domora-spa')->plainTextToken,
            'user' => new UserResource($user->load('roles')),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Déconnecté.']);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('roles'));
    }

    public function updateProfile(UpdateProfileRequest $request, ImageOptimizer $images): UserResource
    {
        $user = $request->user();
        $data = $request->safe()->except(['avatar']);

        if ($request->hasFile('avatar')) {
            $images->delete($user->avatar_path);
            $data['avatar_path'] = $images->store($request->file('avatar'), 'avatars')['path'];
        }

        $user->update($data);

        return new UserResource($user->load('roles'));
    }

    public function becomePro(BecomeProRequest $request, ImageOptimizer $images, PlatformService $platform): UserResource
    {
        $user = $request->user();
        $user->update([
            'partner_type' => 'professional',
            'company_name' => $request->string('company_name')->toString(),
            'registration_number' => $request->string('registration_number')->toString(),
            'professional_status' => 'pending',
            'professional_document_path' => $images->storeDocument($request->file('professional_document'), 'documents/professional'),
        ]);

        $professionalRole = Role::where('slug', 'professional')->firstOrFail();

        if (! $user->roles()->whereKey($professionalRole->id)->exists()) {
            $user->roles()->attach($professionalRole);
        }

        $platform->notifyAdmins(
            'professional.pending',
            'Demande de statut professionnel',
            $user->name.' demande la validation de son statut professionnel.',
            ['user_id' => $user->id],
        );
        $platform->audit($user, 'professional.requested', User::class, $user->id);

        return new UserResource($user->load('roles'));
    }

    public function destroyAccount(Request $request, PlatformService $platform): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string'],
            'listings_action' => ['required', Rule::in(['archive', 'delete'])],
        ]);

        $user = $request->user();

        if (! Hash::check($validated['password'], $user->password)) {
            return response()->json(['message' => 'Mot de passe incorrect.'], 422);
        }

        $avatarPath = $user->avatar_path;
        $documentPath = $user->professional_document_path;

        DB::transaction(function () use ($user, $validated, $platform): void {
            $expiryDays = $platform->settingInt('account_purge_days', 30);

            if ($validated['listings_action'] === 'archive') {
                $user->listings()->update(['status' => 'archived', 'availability' => 'unavailable']);
            } else {
                $user->listings()->forceDelete();
            }

            $platform->audit($user, 'account.deleted', User::class, $user->id, ['listings_action' => $validated['listings_action']]);
            $user->tokens()->delete();
            $user->update([
                'account_status' => 'deleted',
                'purge_at' => now()->addDays($expiryDays),
                'avatar_path' => null,
                'professional_document_path' => null,
            ]);
            $user->delete();
        });

        Storage::disk('public')->delete([$avatarPath, $documentPath]);

        return response()->json(['message' => 'Compte supprimé. Vos données seront purgées selon la politique RGPD.']);
    }
}
