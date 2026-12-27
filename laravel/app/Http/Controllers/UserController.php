<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Resources\UserResource;
use App\Mail\TemporaryPasswordMail;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class UserController extends Controller
{
    /**
     * Display a paginated listing of users with optional search, role, and status filters.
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

        try {
            $query = User::query()->with('role');

            if (!empty($search)) {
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
            Log::error('Failed fetching users', [
                'exception' => $e,
            ]);

            return response()->json([
                'message' => 'Unable to retrieve users.',
            ], 500);
        }
    }

    /**
     * Store a newly created user and dispatch temporary credentials.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            $role = Role::where('slug', $validated['role'])->firstOrFail();
            $tempPassword = Str::password(10);

            $user = DB::transaction(function () use ($validated, $role, $tempPassword): User {
                return User::create([
                    'first_name'           => $validated['first_name'],
                    'last_name'            => $validated['last_name'],
                    'email'                => $validated['email'],
                    'password'             => Hash::make($tempPassword),
                    'role_id'              => $role->id,
                    'status'               => 'active',
                    'must_change_password' => true,
                ]);
            });

            $emailSent = true;

            try {
                Mail::to($user->email)->send(new TemporaryPasswordMail($user, $tempPassword));
            } catch (Throwable $mailException) {
                $emailSent = false;

                Log::warning('User created, but failed to send temporary password email', [
                    'user_id'   => $user->id,
                    'email'     => $user->email,
                    'exception' => $mailException,
                ]);
            }

            $user->load('role');

            return response()->json([
                'message'    => $emailSent
                    ? 'User created successfully.'
                    : 'User created, but the temporary password email could not be sent.',
                'email_sent' => $emailSent,
                'user'       => new UserResource($user),
            ], 201);
            
        } catch (Throwable $e) {
            Log::error('Failed creating user', [
                'email'     => $validated['email'] ?? null,
                'exception' => $e,
            ]);

            return response()->json([
                'message' => 'Unable to create user account.',
            ], 500);
        }
    }

    /**
     * Regenerate a temporary password, require password change on next sign-in,
     * and retry sending the temporary password email (returning a one-time fallback
     * password only if email delivery fails).
     */
    public function resendTemporaryPassword(User $user): JsonResponse
    {
        try {
            if ($user->id === auth()->id()) {
                return response()->json([
                    'message' => 'You cannot resend a temporary password to your own account.',
                ], 422);
            }

            $tempPassword = Str::password(10);

            DB::transaction(function () use ($user, $tempPassword): void {
                $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

                if ($lockedUser->status !== 'active') {
                    throw new HttpException(422, 'Cannot send a temporary password to a deactivated account.');
                }

                if (! $lockedUser->must_change_password) {
                    throw new HttpException(422, 'The selected user has already updated their password.');
                }

                $lockedUser->update([
                    'password'             => Hash::make($tempPassword),
                    'must_change_password' => true,
                ]);
            });

            $emailSent = true;

            try {
                Mail::to($user->email)->send(new TemporaryPasswordMail($user, $tempPassword));
            } catch (Throwable $mailException) {
                $emailSent = false;

                Log::warning('Temporary password regenerated, but email delivery failed', [
                    'admin_id'    => auth()->id(),
                    'target_user' => $user->id,
                    'email'       => $user->email,
                    'exception'   => $mailException,
                ]);
            }

            Log::info('Temporary password regenerated for user', [
                'admin_id'    => auth()->id(),
                'target_user' => $user->id,
                'email_sent'  => $emailSent,
            ]);

            $user->refresh()->load('role');

            return response()->json([
                'message'            => $emailSent
                    ? 'Temporary password emailed successfully.'
                    : 'Temporary password generated, but email delivery failed. Share it securely and require immediate change.',
                'email_sent'         => $emailSent,
                // Only expose a one-time fallback password when email fails so admins can hand it off out-of-band
                'temporary_password' => $emailSent ? null : $tempPassword,
                'user'               => new UserResource($user),
            ], 200);
        } catch (HttpException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        } catch (Throwable $e) {
            Log::error('Failed resending temporary password', [
                'admin_id'    => auth()->id(),
                'target_user' => $user->id,
                'exception'   => $e,
            ]);

            return response()->json([
                'message' => 'Unable to resend temporary password.',
            ], 500);
        }
    }

    /**
     * Update an existing user with self-demotion and last-man-standing guardrails.
     */
    public function update(StoreUserRequest $request, User $user): JsonResponse
    {
        $validated = $request->validated();

        try {
            $role = Role::where('slug', $validated['role'])->firstOrFail();
            $currentRoleSlug = $user->role?->slug;

            if ((int) auth()->id() === (int) $user->id && $validated['role'] !== 'admin') {
                return response()->json([
                    'error' => 'You cannot remove administrator privileges from your own account.',
                ], 422);
            }

            $guardError = null;

            DB::transaction(function () use ($user, $role, $validated, $currentRoleSlug, &$guardError): void {
                $lockedUser = User::whereKey($user->id)->lockForUpdate()->first();

                if (!$lockedUser) {
                    $guardError = 'User account could not be found.';
                    return;
                }

                if (
                    $currentRoleSlug &&
                    $currentRoleSlug !== $validated['role'] &&
                    $lockedUser->status === 'active'
                ) {
                    $activeInCurrentRole = User::where('status', 'active')
                        ->whereHas('role', fn (Builder $q) => $q->where('slug', $currentRoleSlug))
                        ->lockForUpdate()
                        ->count();

                    if ($activeInCurrentRole <= 1) {
                        $guardError = "Cannot change role: at least one active {$currentRoleSlug} account must remain.";
                        return;
                    }
                }

                $updateData = [
                    'first_name' => $validated['first_name'],
                    'last_name'  => $validated['last_name'],
                    'email'      => $validated['email'],
                    'role_id'    => $role->id,
                ];

                if (!empty($validated['password'])) {
                    $updateData['password'] = Hash::make($validated['password']);
                }

                $lockedUser->update($updateData);
            });

            if ($guardError) {
                return response()->json([
                    'error' => $guardError,
                ], 422);
            }

            $user->refresh()->load('role');

            return response()->json([
                'message' => 'User updated successfully.',
                'user'    => new UserResource($user),
            ], 200);
        } catch (Throwable $e) {
            Log::error('Failed updating user', [
                'user_id'   => $user->id,
                'exception' => $e,
            ]);

            return response()->json([
                'message' => 'Unable to update user account.',
            ], 500);
        }
    }

    /**
     * Toggle active/deactivated status non-destructively with self-lockout and last-man-standing guardrails.
     */
    public function toggleStatus(User $user): JsonResponse
    {
        if ((int) auth()->id() === (int) $user->id) {
            return response()->json([
                'error' => 'You cannot change the status of your own account.',
            ], 422);
        }

        try {
            $guardError = null;
            $nextStatus = null;

            DB::transaction(function () use ($user, &$nextStatus, &$guardError): void {
                $lockedUser = User::whereKey($user->id)->lockForUpdate()->first();

                if (!$lockedUser) {
                    $guardError = 'User account could not be found.';
                    return;
                }

                $nextStatus = $lockedUser->status === 'active' ? 'deactivated' : 'active';
                $roleSlug = $user->role?->slug;

                if ($lockedUser->status === 'active' && $nextStatus === 'deactivated' && $roleSlug) {
                    $activeInRole = User::where('status', 'active')
                        ->whereHas('role', fn (Builder $q) => $q->where('slug', $roleSlug))
                        ->lockForUpdate()
                        ->count();

                    if ($activeInRole <= 1) {
                        $guardError = "Cannot deactivate: at least one active {$roleSlug} account must remain.";
                        return;
                    }
                }

                $lockedUser->update(['status' => $nextStatus]);
            });

            if ($guardError) {
                return response()->json([
                    'error' => $guardError,
                ], 422);
            }

            $user->refresh()->load('role');

            return response()->json([
                'message' => "User status set to {$nextStatus} successfully.",
                'user'    => new UserResource($user),
            ], 200);
        } catch (Throwable $e) {
            Log::error('Failed toggling user status', [
                'user_id'   => $user->id,
                'exception' => $e,
            ]);

            return response()->json([
                'message' => 'Unable to update user status.',
            ], 500);
        }
    }
}