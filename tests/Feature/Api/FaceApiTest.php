<?php

use App\Models\User;
use App\Models\UserFace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
});

test('user can list their own faces', function () {
    $user = User::factory()->create();
    $face = UserFace::factory()->create(['user_id' => $user->id, 'is_primary' => true]);

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/faces');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $face->id)
        ->assertJsonPath('data.0.is_primary', true);
});

test('photo_url in index points to the proxy endpoint', function () {
    $user = User::factory()->create();
    $face = UserFace::factory()->create(['user_id' => $user->id]);

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/faces');

    $photoUrl = $response->json('data.0.photo_url');
    expect($photoUrl)->toContain("/api/faces/{$face->id}/photo");
});

test('authenticated user can stream their face photo', function () {
    $user = User::factory()->create();
    $file = UploadedFile::fake()->image('face.jpg');
    $path = $file->store("faces/{$user->id}", 'local');

    $face = UserFace::factory()->create([
        'user_id' => $user->id,
        'photo_path' => $path,
    ]);

    Sanctum::actingAs($user);

    $response = $this->get("/api/faces/{$face->id}/photo");

    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toContain('image/jpeg');
});

test('user cannot stream another users face photo', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $file = UploadedFile::fake()->image('face.jpg');
    $path = $file->store("faces/{$owner->id}", 'local');

    $face = UserFace::factory()->create([
        'user_id' => $owner->id,
        'photo_path' => $path,
    ]);

    Sanctum::actingAs($other);

    $this->get("/api/faces/{$face->id}/photo")->assertForbidden();
});

test('photo endpoint returns 404 when file missing from disk', function () {
    $user = User::factory()->create();
    $face = UserFace::factory()->create([
        'user_id' => $user->id,
        'photo_path' => 'faces/999/nonexistent.jpg',
    ]);

    Sanctum::actingAs($user);

    $this->get("/api/faces/{$face->id}/photo")->assertNotFound();
});

test('user can upload a face photo and gets proxy url back', function () {
    $user = User::factory()->create();
    $file = UploadedFile::fake()->image('selfie.jpg', 200, 200);

    Sanctum::actingAs($user);

    $response = $this->postJson('/api/faces', ['photo' => $file]);

    $response->assertCreated()
        ->assertJsonPath('data.is_primary', true)
        ->assertJsonStructure(['data' => ['id', 'is_primary', 'photo_url']]);

    $photoUrl = $response->json('data.photo_url');
    $faceId = $response->json('data.id');
    expect($photoUrl)->toContain("/api/faces/{$faceId}/photo");
});

test('user can delete their own face photo', function () {
    $user = User::factory()->create();
    $file = UploadedFile::fake()->image('face.jpg');
    $path = $file->store("faces/{$user->id}", 'local');

    $face = UserFace::factory()->create([
        'user_id' => $user->id,
        'photo_path' => $path,
        'is_primary' => true,
    ]);

    Sanctum::actingAs($user);

    $this->deleteJson("/api/faces/{$face->id}")
        ->assertOk()
        ->assertJsonPath('message', 'Face photo deleted successfully.');

    $this->assertDatabaseMissing('user_faces', ['id' => $face->id]);
    Storage::disk('local')->assertMissing($path);
});
