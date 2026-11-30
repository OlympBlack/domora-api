<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use App\Services\PlatformService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $users = User::query()
            ->with('roles')
            ->when($request->filled('status'), fn ($query) => $query->where('account_status', $request->string('status')))
            ->when($request->filled('role'), fn ($query) => $query->whereHas('roles', fn ($q) => $q->where('slug', $request->string('role'))))
            ->when($request->filled('professional_status'), fn ($query) => $query->where('professional_status', $request->string('professional_status')))
            ->when($request->filled('q'), function ($query) use ($request): void {
                $search = '%'.mb_strtolower((string) $request->string('q')).'%';
                $query->where(function ($query) use ($search): void {
                    $query->whereRaw('LOWER(name) LIKE ?', [$search])->orWhereRaw('LOWER(email) LIKE ?', [$search]);
                });
            })
            ->latest()
            ->paginate(min(50, max(6, $request->integer('per_page', 12))));

        return UserResource::collection($users);
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user->load('roles'));
    }

    public function store(Request $request, PlatformService $platform): JsonResponse
    {
        $this->authorize('platform.permission', 'manage-users');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'string', 'exists:roles,slug'],
            'partner_type' => ['nullable', Rule::in(['individual', 'professional'])],
        ]);

        $user = User::create([
            ...$validated,
            'email_verified_at' => now(),
            'consent_gcu_at' => now(),
            'professional_status' => $validated['partner_type'] === 'professional' ? 'approved' : 'none',
        ]);
        $user->roles()->attach(Role::where('slug', $validated['role'])->firstOrFail());

        $platform->audit($request->user(), 'user.created', User::class, $user->id, ['role' => $validated['role']]);

        return (new UserResource($user->load('roles')))->response()->setStatusCode(201);
    }

    public function update(UpdateUserRequest $request, User $user, PlatformService $platform): UserResource
    {
        $data = $request->safe()->except(['role']);
        $user->update($data);

        if ($request->filled('role')) {
            $role = Role::where('slug', $request->string('role'))->firstOrFail();
            $user->roles()->sync([$role->id]);
        }

        $platform->audit($request->user(), 'user.updated', User::class, $user->id, $request->safe()->toArray());
        $platform->notify($user, 'account.updated', 'Votre compte', 'Votre compte a été mis à jour par l\'administration.');

        return new UserResource($user->load('roles'));
    }

    public function destroy(User $user, PlatformService $platform): JsonResponse
    {
        $this->authorize('platform.permission', 'manage-users');
        abort_if($user->id === auth()->id(), 422, 'Vous ne pouvez pas supprimer votre propre compte.');

        $user->listings()->update(['status' => 'archived', 'availability' => 'unavailable']);
        $user->tokens()->delete();
        $user->update(['account_status' => 'deleted', 'purge_at' => now()->addDays(30)]);
        $platform->audit(auth()->user(), 'user.deleted', User::class, $user->id);
        $user->delete();

        return response()->json(['message' => 'Compte supprimé.']);
    }

    public function updateProfessionalStatus(Request $request, User $user, PlatformService $platform): UserResource
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $status = $validated['status'];

        $user->update(['professional_status' => $status]);

        if ($status === 'approved') {
            $role = Role::where('slug', 'professional')->firstOrFail();

            if (! $user->roles()->whereKey($role->id)->exists()) {
                $user->roles()->attach($role);
            }

            $platform->notify($user, 'professional.approved', 'Statut professionnel', 'Votre demande de statut professionnel a été approuvée.');
        } else {
            $platform->notify($user, 'professional.rejected', 'Statut professionnel', 'Votre demande de statut professionnel a été rejetée.'.($validated['note'] ? ' Motif : '.$validated['note'] : ''));
        }

        $platform->audit($request->user(), 'professional.updated', User::class, $user->id, $validated);

        return new UserResource($user->load('roles'));
    }
}
