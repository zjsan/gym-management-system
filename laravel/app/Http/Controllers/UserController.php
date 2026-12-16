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

        $defaultPerPage = 10;

        $perPage = (int) $request->query('per_page', $defaultPerPage);

        //check if it is integer and greater than 0, and set a maximum limit of 100 to prevent abuse
        if ($perPage <= 0 || $perPage > 100) {
            $perPage = $defaultPerPage; // fallback to default 
        }

        $search = $request->query('search');//fetch the search query parameter in the url for server-side searching
        $role = $request->query('role'); // filtering by role slug if provided

        $query = User::query()->with('role'); // Eager load role before paginating
        try {

           // Server-side searching by user email, name
            if (!empty($search)) {
                $query->where(function (Builder $subQuery) use ($search) {
                    $subQuery->where('email', 'LIKE', "%{$search}%")
                        ->orWhere('first_name', 'LIKE', "%{$search}%")
                        ->orWhere('last_name', 'LIKE', "%{$search}%")
                        ->orWhere(DB::raw('CONCAT(first_name, " ", last_name)'), 'LIKE', "%{$search}%");
                });
            }  
            
            // Server-side filtering by role slug
            if (!empty($role)) {
                $query->whereHas('role', function (Builder $roleQuery) use ($role) {
                    $roleQuery->where('slug', $role);
                });
            }

            //apply default ordering by creation date, showing oldest entries first
            $query->orderBy('users.created_at', 'asc');

            
            $users = $query->paginate($perPage);

            // Returns users with their role object attached using the UserResource
            return UserResource::collection($users)->response();
            
        } catch (Exception $e) {
            Log::error("Failed fetching users: " . $e->getMessage());
            return response()->json(['error' => 'Unable to retrieve users.'], 500);
        }
     
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $validated = $request->validated();

        // ind the Role ID based on the slug sent from Vue
        $role = Role::where('slug', $validated['role'])->firstOrFail();

        $tempPassword = Str::password(10); // Secure plaintext password

        $user = DB::transaction(function () use ($validated, $role, $tempPassword): User {
            return User::create([
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $validated['email'],
                'password' => Hash::make($tempPassword),
                'role_id' => $role->id,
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
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //  
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(StoreUserRequest $request, User $user)
    {
        //
        $validated = $request->validated();
        $role = Role::where('slug', $validated['role'])->firstOrFail();//fetch the role id based on the slug

        // check for self-demotion if necessary
        if (auth()->id() === $user->id && $validated['role'] !== 'admin') {
            return response()->json(['error' => 'You cannot strip administrator privileges from your own account.'], 422);
        }

        //update the user table
        $updateData =[
            'first_name' => $validated['first_name'],
            'last_name'  => $validated['last_name'],
            'email'      => $validated['email'],
            'role_id'    => $role->id,
        ];

        //hash the password if it is updated
        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);

        return response()->json($user->load('role'));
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


    public function toggleStatus(User $user)
    {
        // Prevent admin from deactivating their own account
        if (auth()->id() === $user->id) {
            return response()->json(['error' => 'You cannot deactivate your own administrator account.'], 422);
        }

        // Toggle status
        $user->status = $user->status === 'active' ? 'deactivated' : 'active';
        $user->save();

        return response()->json([
            'message' => 'User status updated successfully.',
            'user' => $user->load('role')
        ]);
    }
}
