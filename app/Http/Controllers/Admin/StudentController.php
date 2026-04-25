<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStudentRequest;
use App\Http\Requests\Admin\UpdateStudentRequest;
use App\Models\Major;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    public function index(Request $request): Response
    {
        $editingStudent = $request->integer('edit')
            ? Student::query()->with(['user', 'major'])->find($request->integer('edit'))
            : null;

        $students = Student::query()
            ->with(['user', 'major'])
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Student $student): array => $this->studentPayload($student));

        return Inertia::render('admin/students/Index', [
            'students' => $students,
            'editingStudent' => $editingStudent ? $this->studentPayload($editingStudent) : null,
            'userOptions' => $this->studentUserOptions($editingStudent),
            'majorOptions' => Major::query()->orderBy('name')->get(['id', 'name']),
            'stats' => [
                'total' => Student::query()->count(),
                'male' => Student::query()->where('gender', 'male')->count(),
                'female' => Student::query()->where('gender', 'female')->count(),
                'majors' => Major::query()->count(),
            ],
        ]);
    }

    public function store(StoreStudentRequest $request): RedirectResponse
    {
        Student::query()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Student created successfully.']);

        return to_route('admin.students.index');
    }

    public function update(UpdateStudentRequest $request, Student $student): RedirectResponse
    {
        $student->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Student updated successfully.']);

        return to_route('admin.students.index');
    }

    public function destroy(Student $student): RedirectResponse
    {
        $student->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Student deleted successfully.']);

        return to_route('admin.students.index');
    }

    /** @return array<int, array<string, mixed>> */
    private function studentUserOptions(?Student $editingStudent = null): array
    {
        return User::query()
            ->where('user_type', 'student')
            ->where(function ($query) use ($editingStudent) {
                $query->whereDoesntHave('student');

                if ($editingStudent) {
                    $query->orWhereKey($editingStudent->user_id);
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
    private function studentPayload(Student $student): array
    {
        return [
            'id' => $student->id,
            'user_id' => $student->user_id,
            'user_name' => $student->user?->name,
            'username' => $student->user?->username,
            'name' => $student->name,
            'class' => $student->class,
            'semester' => $student->semester,
            'gender' => $student->gender,
            'major_id' => $student->major_id,
            'major' => $student->major?->name,
        ];
    }
}
