<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Resources\UserResource;
use App\Mail\TemporaryPasswordMail;
use App\Models\Role;
use App\Models\User;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search'   => ['nullable', 'string', 'max:100'],
            'role'     => ['nullable', 'string', 'max:50'],
            'status'   => ['nullable', 'string', 'in:active,deactivated'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page'     => ['nullable', 'integer', 'min:1'],
        ]);

        $perPage = $validated['per_page'] ?? 10;
        $search  = isset($validated['search']) ? trim($validated['search']) : null;
        $role    = $validated['role'] ?? null;
        $status  = $validated['status'] ?? null;

        $query = User::query()->with('role');

        try {
            if (!empty($search)) {

                //escape special characters for LIKE query to prevent SQL injection and ensure accurate search results
                $escapedSearch = str_replace(
                    ['\\', '%', '_'],
                    ['\\\\', '\\%', '\\_'],
                    $search
                );

                $query->where(function (Builder $subQuery) use ($escapedSearch) {
                    $subQuery->where('email', 'LIKE', "%{$escapedSearch}%")
                        ->orWhere('first_name', 'LIKE', "%{$escapedSearch}%")
                        ->orWhere('last_name', 'LIKE', "%{$escapedSearch}%")
                        ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$escapedSearch}%"]);
                });
            }

            if (!empty($role)) {
                $query->whereHas('role', function (Builder $roleQuery) use ($role) {
                    $roleQuery->where('slug', $role);
                });
            }

            if (!empty($status)) {
                $query->where('status', $status);
            }

            $query->orderBy('users.created_at', 'asc');

            $users = $query->paginate($perPage);

            return UserResource::collection($users)->response();
        } catch (Throwable $e) {
            Log::error('Failed fetching users: ' . $e->getMessage());

            return response()->json([
                'message' => 'Unable to retrieve users.',
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $role = Role::where('slug', $validated['role'])->firstOrFail();
        $tempPassword = Str::password(10);

        $user = DB::transaction(function () use ($validated, $role, $tempPassword): User {
            return User::create([
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $validated['email'],
                'password' => Hash::make($tempPassword),
                'role_id' => $role->id,
                'status' => 'active',
                'must_change_password' => true,
            ]);
        });

        try {
            Mail::to($user->email)->send(new TemporaryPasswordMail($user, $tempPassword));
        } catch (Throwable $e) {
            Log::warning('User created, but failed to send temporary password email', [
                'user_id' => $user->id,
                'email' => $user->email,
                'exception' => $e,
            ]);
        }

        $user->load('role');

        return response()->json([
            'message' => 'User created successfully.',
            'user' => new UserResource($user),
        ], 201);
    }

    /**
     * Update the specified resource in storage.
     */

    public function update(StoreUserRequest $request, User $user): JsonResponse
    {
        $validated = $request->validated();
        $role = Role::where('slug', $validated['role'])->firstOrFail();
        $currentRoleSlug = $user->role?->slug;

        if (auth()->id() === $user->id && $validated['role'] !== 'admin') {
            return response()->json([
                'error' => 'You cannot strip administrator privileges from your own account.',
            ], 422);
        }

        // Last-man-standing guard when demoting the last active user of a role
        if ($currentRoleSlug && $currentRoleSlug !== $validated['role'] && $user->status === 'active') {
            $activeInCurrentRole = User::where('status', 'active')
                ->whereHas('role', fn (Builder $q) => $q->where('slug', $currentRoleSlug))
                ->count();

            if ($activeInCurrentRole <= 1) {
                return response()->json([
                    'error' => "Cannot change role: at least one active {$currentRoleSlug} account must remain.",
                ], 422);
            }
        }

        $updateData = [
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'role_id' => $role->id,
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);
        $user->load('role');

        return response()->json([
            'message' => 'User updated successfully.',
            'user' => new UserResource($user),
        ]);
    }

    // /**
    //  * Remove the specified resource from storage.
    //  */
    // public function destroy(User $user)
    // {
    //     // Prevent admin from deleting their own account
    //     if (auth()->id() === $user->id) {
    //         return response()->json(['error' => 'You cannot delete your own active administrator account.'], 422);
    //     }
        
    //     $user->delete();
    //         return response()->json(['message' => 'User deleted'], 200);
    // }


    public function toggleStatus(User $user): JsonResponse
    {
        if (auth()->id() === $user->id) {
            return response()->json([
                'error' => 'You cannot deactivate your own administrator account.',
            ], 422);
        }

        $nextStatus = $user->status === 'active' ? 'deactivated' : 'active';
        $roleSlug = $user->role?->slug;

        if ($user->status === 'active' && $nextStatus === 'deactivated' && $roleSlug) {
            $activeInRole = User::where('status', 'active')
                ->whereHas('role', fn (Builder $q) => $q->where('slug', $roleSlug))
                ->count();

            if ($activeInRole <= 1) {
                return response()->json([
                    'error' => "Cannot deactivate: at least one active {$roleSlug} account must remain.",
                ], 422);
            }
        }

        $user->update(['status' => $nextStatus]);
        $user->load('role');

        return response()->json([
            'message' => 'User status updated successfully.',
            'user' => new UserResource($user),
        ]);
    }
}
