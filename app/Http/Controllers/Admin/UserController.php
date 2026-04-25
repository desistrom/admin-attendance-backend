<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $editingUser = $request->integer('edit')
            ? User::query()->find($request->integer('edit'))
            : null;

        $users = User::query()
            ->with(['student.major', 'teacher'])
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (User $user): array => $this->userPayload($user));

        return Inertia::render('admin/users/Index', [
            'users' => $users,
            'editingUser' => $editingUser ? $this->userPayload($editingUser) : null,
            'stats' => [
                'total' => User::query()->count(),
                'admins' => User::query()->where('user_type', 'admin')->count(),
                'students' => User::query()->where('user_type', 'student')->count(),
                'teachers' => User::query()->where('user_type', 'teacher')->count(),
            ],
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        User::query()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'User created successfully.']);

        return to_route('admin.users.index');
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $user->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'User updated successfully.']);

        return to_route('admin.users.index');
    }

    public function destroy(User $user): RedirectResponse
    {
        $user->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'User deleted successfully.']);

        return to_route('admin.users.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'code' => $user->code,
            'name' => $user->name,
            'email' => $user->email,
            'username' => $user->username,
            'status' => $user->status,
            'user_type' => $user->user_type,
            'is_superadmin' => $user->is_superadmin,
            'student' => $user->student ? [
                'class' => $user->student->class,
                'major' => $user->student->major?->name,
            ] : null,
            'teacher' => $user->teacher ? [
                'subject' => $user->teacher->subject,
                'class' => $user->teacher->class,
            ] : null,
        ];
    }
}
