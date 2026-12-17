<?php

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
});

test('post can be created with a file attachment', function () {
    Sanctum::actingAs(User::factory()->create());

    $response = $this->postJson('/api/posts', [
        'title' => 'Artikel dengan gambar',
        'content' => 'Isi artikel',
        'file' => UploadedFile::fake()->image('foto.jpg'),
    ]);

    $response->assertCreated()
        ->assertJsonPath('file_name', 'foto.jpg')
        ->assertJsonMissingPath('file_path');

    $post = Post::first();
    expect($response->json('file_url'))->toEndWith("/api/posts/{$post->id}/file");
    Storage::disk('local')->assertExists($post->file_path);
});

test('post can still be created without a file', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/posts', ['title' => 'Tanpa file', 'content' => 'Isi'])
        ->assertCreated()
        ->assertJsonPath('file_url', null)
        ->assertJsonPath('file_name', null);
});

test('file attachment can be downloaded publicly', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);
    $id = $this->postJson('/api/posts', [
        'title' => 'PDF',
        'content' => 'Isi',
        'file' => UploadedFile::fake()->create('materi.pdf', 100, 'application/pdf'),
    ])->json('id');

    $this->get("/api/posts/{$id}/file")
        ->assertOk()
        ->assertHeader('content-disposition', 'inline; filename=materi.pdf');
});

test('file endpoint returns 404 when post has no file', function () {
    Sanctum::actingAs(User::factory()->create());
    $id = $this->postJson('/api/posts', ['title' => 'A', 'content' => 'B'])->json('id');

    $this->getJson("/api/posts/{$id}/file")->assertNotFound();
});

test('invalid or oversized files are rejected with 422', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/posts', [
        'title' => 'Exe',
        'content' => 'Isi',
        'file' => UploadedFile::fake()->create('virus.exe', 10),
    ])->assertUnprocessable()->assertJsonValidationErrors('file');

    $this->postJson('/api/posts', [
        'title' => 'Besar',
        'content' => 'Isi',
        'file' => UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf'),
    ])->assertUnprocessable()->assertJsonValidationErrors('file');
});

test('updating with a new file replaces the old one using method spoofing', function () {
    Sanctum::actingAs(User::factory()->create());
    $id = $this->postJson('/api/posts', [
        'title' => 'Lama',
        'content' => 'Isi',
        'file' => UploadedFile::fake()->image('lama.png'),
    ])->json('id');
    $oldPath = Post::find($id)->file_path;

    // Multipart + _method=PATCH (seperti yang dikirim aplikasi Flutter)
    $this->post("/api/posts/{$id}", [
        '_method' => 'PATCH',
        'title' => 'Baru',
        'file' => UploadedFile::fake()->image('baru.png'),
    ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('title', 'Baru')
        ->assertJsonPath('file_name', 'baru.png');

    Storage::disk('local')->assertMissing($oldPath);
    Storage::disk('local')->assertExists(Post::find($id)->file_path);
});

test('attachment can be removed on update', function () {
    Sanctum::actingAs(User::factory()->create());
    $id = $this->postJson('/api/posts', [
        'title' => 'Ada file',
        'content' => 'Isi',
        'file' => UploadedFile::fake()->image('foto.png'),
    ])->json('id');
    $oldPath = Post::find($id)->file_path;

    $this->patchJson("/api/posts/{$id}", ['remove_file' => true])
        ->assertOk()
        ->assertJsonPath('file_url', null);

    Storage::disk('local')->assertMissing($oldPath);
});

test('deleting a post also deletes its file', function () {
    Sanctum::actingAs(User::factory()->create());
    $id = $this->postJson('/api/posts', [
        'title' => 'Hapus',
        'content' => 'Isi',
        'file' => UploadedFile::fake()->image('foto.png'),
    ])->json('id');
    $path = Post::find($id)->file_path;

    $this->deleteJson("/api/posts/{$id}")->assertOk();

    Storage::disk('local')->assertMissing($path);
});

test('other users cannot replace the attachment', function () {
    Sanctum::actingAs(User::factory()->create());
    $id = $this->postJson('/api/posts', [
        'title' => 'Milik Budi',
        'content' => 'Isi',
        'file' => UploadedFile::fake()->image('budi.png'),
    ])->json('id');

    Sanctum::actingAs(User::factory()->create());
    $this->post("/api/posts/{$id}", [
        '_method' => 'PATCH',
        'file' => UploadedFile::fake()->image('hack.png'),
    ], ['Accept' => 'application/json'])->assertForbidden();
});
