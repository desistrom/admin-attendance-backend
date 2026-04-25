<?php

use App\Models\Major;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('admin can view master data pages and non admin is forbidden', function () {
    $admin = User::factory()->admin()->create();
    $student = User::factory()->create();

    $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('admin/users/Index'));
    $this->actingAs($admin)->get(route('admin.majors.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('admin/majors/Index'));
    $this->actingAs($admin)->get(route('admin.students.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('admin/students/Index'));
    $this->actingAs($admin)->get(route('admin.teachers.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('admin/teachers/Index'));

    $this->actingAs($student)->get(route('admin.users.index'))->assertForbidden();
});

test('admin can create update and delete users', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'code' => 'USR999',
        'name' => 'Operator Admin',
        'email' => 'operator@example.com',
        'username' => 'operator',
        'password' => 'secret123',
        'status' => 'active',
        'user_type' => 'admin',
        'is_superadmin' => true,
    ])->assertRedirect(route('admin.users.index'));

    $user = User::query()->firstWhere('username', 'operator');

    expect($user)->not->toBeNull();

    $this->actingAs($admin)->put(route('admin.users.update', $user), [
        'code' => 'USR999',
        'name' => 'Operator Updated',
        'email' => 'operator@example.com',
        'username' => 'operator',
        'password' => '',
        'status' => 'inactive',
        'user_type' => 'admin',
        'is_superadmin' => false,
    ])->assertRedirect(route('admin.users.index'));

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => 'Operator Updated',
        'status' => 'inactive',
        'is_superadmin' => false,
    ]);

    $this->actingAs($admin)->delete(route('admin.users.destroy', $user))->assertRedirect(route('admin.users.index'));
    $this->assertModelMissing($user);
});

test('admin can create update and delete majors', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.majors.store'), [
        'name' => 'Bahasa',
    ])->assertRedirect(route('admin.majors.index'));

    $major = Major::query()->firstWhere('name', 'Bahasa');
    expect($major)->not->toBeNull();

    $this->actingAs($admin)->put(route('admin.majors.update', $major), [
        'name' => 'Bahasa dan Sastra',
    ])->assertRedirect(route('admin.majors.index'));

    $this->assertDatabaseHas('majors', ['id' => $major->id, 'name' => 'Bahasa dan Sastra']);

    $this->actingAs($admin)->delete(route('admin.majors.destroy', $major))->assertRedirect(route('admin.majors.index'));
    $this->assertModelMissing($major);
});

test('admin can create update and delete students and teachers', function () {
    $admin = User::factory()->admin()->create();
    $major = Major::factory()->create();
    $studentUser = User::factory()->create(['user_type' => 'student']);
    $teacherUser = User::factory()->teacher()->create();

    $this->actingAs($admin)->post(route('admin.students.store'), [
        'user_id' => $studentUser->id,
        'name' => 'Student One',
        'class' => '11-RPL-2',
        'semester' => 5,
        'gender' => 'female',
        'major_id' => $major->id,
    ])->assertRedirect(route('admin.students.index'));

    $student = Student::query()->firstWhere('user_id', $studentUser->id);
    expect($student)->not->toBeNull();

    $this->actingAs($admin)->put(route('admin.students.update', $student), [
        'user_id' => $studentUser->id,
        'name' => 'Student Updated',
        'class' => '12-RPL-1',
        'semester' => 6,
        'gender' => 'female',
        'major_id' => $major->id,
    ])->assertRedirect(route('admin.students.index'));

    $this->assertDatabaseHas('students', ['id' => $student->id, 'name' => 'Student Updated', 'class' => '12-RPL-1']);

    $this->actingAs($admin)->post(route('admin.teachers.store'), [
        'user_id' => $teacherUser->id,
        'name' => 'Teacher One',
        'subject' => 'Matematika',
        'class' => '10-A',
    ])->assertRedirect(route('admin.teachers.index'));

    $teacher = Teacher::query()->firstWhere('user_id', $teacherUser->id);
    expect($teacher)->not->toBeNull();

    $this->actingAs($admin)->put(route('admin.teachers.update', $teacher), [
        'user_id' => $teacherUser->id,
        'name' => 'Teacher Updated',
        'subject' => 'Fisika',
        'class' => '11-A',
    ])->assertRedirect(route('admin.teachers.index'));

    $this->assertDatabaseHas('teachers', ['id' => $teacher->id, 'name' => 'Teacher Updated', 'subject' => 'Fisika']);

    $this->actingAs($admin)->delete(route('admin.students.destroy', $student))->assertRedirect(route('admin.students.index'));
    $this->actingAs($admin)->delete(route('admin.teachers.destroy', $teacher))->assertRedirect(route('admin.teachers.index'));

    $this->assertModelMissing($student);
    $this->assertModelMissing($teacher);
});
