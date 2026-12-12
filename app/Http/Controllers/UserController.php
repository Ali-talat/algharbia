<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(UserManagementService $users)
    {
        abort_unless(auth()->user()->can('users.view'), 403);

        return view('users', [
            'users' => $users->visibleUsers(auth()->user()),
            'roles' => $users->assignableRoles(auth()->user()),
        ]);
    }

    public function store(Request $request, UserManagementService $users)
    {
        abort_unless(auth()->user()->can('users.create'), 403);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|string|exists:roles,name',
        ]);

        $users->create($request->user(), $data);

        return back()->with('ok', 'تمت إضافة المستخدم.');
    }

    public function update(Request $request, User $user, UserManagementService $users)
    {
        abort_unless($request->user()->can('users.edit'), 403);
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:100',
            'email' => 'sometimes|required|email|max:255|unique:users,email,'.$user->id,
            'password' => 'nullable|string|min:8',
            'role' => 'sometimes|required|string|exists:roles,name',
            'active' => 'sometimes|boolean',
        ]);

        $users->update($request->user(), $user, $data);

        return back()->with('ok', 'تم تعديل بيانات المستخدم.');
    }

    public function destroy(Request $request, User $user, UserManagementService $users)
    {
        abort_unless($request->user()->can('users.delete'), 403);
        $users->delete($request->user(), $user);

        return back()->with('ok', 'تم حذف المستخدم.');
    }
}
