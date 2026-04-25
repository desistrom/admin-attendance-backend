<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMajorRequest;
use App\Http\Requests\Admin\UpdateMajorRequest;
use App\Models\Major;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MajorController extends Controller
{
    public function index(Request $request): Response
    {
        $editingMajor = $request->integer('edit')
            ? Major::query()->find($request->integer('edit'))
            : null;

        $majors = Major::query()
            ->withCount('students')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Major $major): array => [
                'id' => $major->id,
                'name' => $major->name,
                'students_count' => $major->students_count,
            ]);

        return Inertia::render('admin/majors/Index', [
            'majors' => $majors,
            'editingMajor' => $editingMajor ? [
                'id' => $editingMajor->id,
                'name' => $editingMajor->name,
            ] : null,
            'stats' => [
                'total' => Major::query()->count(),
                'students' => Major::query()->withCount('students')->get()->sum('students_count'),
            ],
        ]);
    }

    public function store(StoreMajorRequest $request): RedirectResponse
    {
        Major::query()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Major created successfully.']);

        return to_route('admin.majors.index');
    }

    public function update(UpdateMajorRequest $request, Major $major): RedirectResponse
    {
        $major->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Major updated successfully.']);

        return to_route('admin.majors.index');
    }

    public function destroy(Major $major): RedirectResponse
    {
        $major->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Major deleted successfully.']);

        return to_route('admin.majors.index');
    }
}
