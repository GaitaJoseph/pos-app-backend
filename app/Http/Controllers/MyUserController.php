<?php

namespace App\Http\Controllers;

use App\Models\MyUser;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MyUserController extends Controller
{
    // 🔒 Access control
    protected function checkAccess()
    {
        if (Auth::user()->role_id != 1) {
            abort(403, 'You are not allowed to perform this action');
        }
    }

    // ✅ Add user to my users
    public function store(Request $request, int $id)
    {
        $this->checkAccess();

        $ownerId = Auth::id();

        // prevent self-ownership
        if ($id === $ownerId) {
            return response()->json([
                'status' => 400,
                'message' => 'User cannot own themselves',
                'error' => true,
            ], 400);
        }

        // prevent duplicate ownership
        $exists = MyUser::where('user_id', $id)->exists();
        if ($exists) {
            return response()->json([
                'status' => 409,
                'message' => 'User already has an owner',
                'error' => true,
            ], 409);
        }

        // ensure user exists
        User::findOrFail($id);

        // create mapping
        $data = MyUser::create([
            'user_id' => $id,
            'owner_id' => $ownerId
        ]);

        return response()->json([
            'status' => 200,
            'message' => 'Successfully added to my users',
            'error' => false,
            'data' => $data
        ]);
    }

    // ✅ List my users
    public function index()
{
    $this->checkAccess();

    $my_users = MyUser::with(['user.role:id,name'])
        ->where('owner_id', Auth::id())
        ->orderBy('created_at', 'asc')
        ->get()
        ->pluck('user');

    return response()->json([
        'status' => 200,
        'message' => 'My users fetched successfully',
        'error' => false,
        'data' => $my_users
    ]);
}
    // ✅ Get all available users (not yet assigned)
    public function allUsers(Request $request)
    {
        $this->checkAccess();

        $per_page = (int) $request->input('per_page', 5);
        $search = $request->input('search');
        $sort_key = $request->input('sort_key', 'created_at');
        $sort_order = $request->input('sort_order', 'asc');

        // prevent invalid sorting
        $allowedSorts = ['name', 'email', 'created_at'];
        if (!in_array($sort_key, $allowedSorts)) {
            $sort_key = 'created_at';
        }

       $query = User::with(['role:id,name'])
                ->select(['id', 'name', 'email', 'role_id']);

        // exclude already assigned users
        $query->whereDoesntHave('ownership');

        // search
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // sorting
        $query->orderBy($sort_key, $sort_order);

        $users = $query->paginate($per_page);

        return response()->json([
            'status' => 200,
            'message' => 'List of users',
            'data' => $users,
            'error' => false,
        ]);
    }

    // ✅ Update user role
    public function updateRole(Request $request, int $id)
    {
        $this->checkAccess();

        $validated = $request->validate([
            'role_id' => 'required|exists:roles,id'
        ]);

        // ensure ownership
        $ownsUser = MyUser::where('user_id', $id)
            ->where('owner_id', Auth::id())
            ->exists();

        if (!$ownsUser) {
            return response()->json([
                'status' => 403,
                'message' => 'You can only update your own users',
                'error' => true,
            ], 403);
        }

        $user = User::findOrFail($id);

        $user->update([
            'role_id' => $validated['role_id']
        ]);

        return response()->json([
            'status' => 200,
            'message' => 'User role updated successfully',
            'error' => false,
            'data' => $user
        ]);
    }

    // ✅ Remove user from my users (reset role)
    public function destroy(int $id)
    {
        $this->checkAccess();

        $ownerId = Auth::id();

        $mapping = MyUser::where('user_id', $id)
            ->where('owner_id', $ownerId)
            ->first();

        if (!$mapping) {
            return response()->json([
                'status' => 403,
                'message' => 'You can only delete your own users',
                'error' => true,
            ], 403);
        }

        $user = User::findOrFail($id);

        // reset role to default (3 = normal user)
        $user->update([
            'role_id' => 3,
        ]);

        // delete mapping only (NOT the user)
        $mapping->delete();

        return response()->json([
            'status' => 200,
            'message' => 'User removed and role reset',
            'error' => false,
        ]);
    }
}