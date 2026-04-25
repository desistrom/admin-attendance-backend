<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTeacherRequest;
use App\Http\Requests\Admin\UpdateTeacherRequest;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeacherController extends Controller
{
    public function index(Request $request): Response
    {
        $editingTeacher = $request->integer('edit')
            ? Teacher::query()->with('user')->find($request->integer('edit'))
            : null;

        $teachers = Teacher::query()
            ->with('user')
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Teacher $teacher): array => $this->teacherPayload($teacher));

        return Inertia::render('admin/teachers/Index', [
            'teachers' => $teachers,
            'editingTeacher' => $editingTeacher ? $this->teacherPayload($editingTeacher) : null,
            'userOptions' => $this->teacherUserOptions($editingTeacher),
            'stats' => [
                'total' => Teacher::query()->count(),
                'with_homeroom' => Teacher::query()->whereNotNull('class')->count(),
            ],
        ]);
    }

    public function store(StoreTeacherRequest $request): RedirectResponse
    {
        Teacher::query()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Teacher created successfully.']);

        return to_route('admin.teachers.index');
    }

    public function update(UpdateTeacherRequest $request, Teacher $teacher): RedirectResponse
    {
        $teacher->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Teacher updated successfully.']);

        return to_route('admin.teachers.index');
    }

    public function destroy(Teacher $teacher): RedirectResponse
    {
        $teacher->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Teacher deleted successfully.']);

        return to_route('admin.teachers.index');
    }

    /** @return array<int, array<string, mixed>> */
    private function teacherUserOptions(?Teacher $editingTeacher = null): array
    {
        return User::query()
            ->where('user_type', 'teacher')
            ->where(function ($query) use ($editingTeacher) {
                $query->whereDoesntHave('teacher');

                if ($editingTeacher) {
                    $query->orWhereKey($editingTeacher->user_id);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'username'])
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'label' => $user->name.' (@'.$user->username.')',
            ])
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    private function teacherPayload(Teacher $teacher): array
    {
        return [
            'id' => $teacher->id,
            'user_id' => $teacher->user_id,
            'user_name' => $teacher->user?->name,
            'username' => $teacher->user?->username,
            'name' => $teacher->name,
            'subject' => $teacher->subject,
            'class' => $teacher->class,
        ];
    }
}
