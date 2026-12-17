<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BlogPostApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_register_login_me_and_logout_flow(): void
    {
        $this->postJson('/api/auth/register', [
            'name'     => 'Budi Santoso',
            'email'    => 'budi@example.com',
            'password' => 'praktikum123',
        ])->assertCreated()
            ->assertJsonPath('user.email', 'budi@example.com');

        $user = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('praktikum123', $user->password));

        $this->postJson('/api/auth/register', [
            'name'     => 'Budi Santoso',
            'email'    => 'budi@example.com',
            'password' => 'praktikum123',
        ])->assertStatus(409);

        $this->postJson('/api/auth/login', [
            'email'    => 'budi@example.com',
            'password' => 'salah12345',
        ])->assertUnauthorized();

        $login = $this->postJson('/api/auth/login', [
            'email'    => 'budi@example.com',
            'password' => 'praktikum123',
        ])->assertOk()
            ->assertJsonStructure(['message', 'token_type', 'access_token', 'user']);

        $token = $login->json('access_token');

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('email', 'budi@example.com');

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/auth/logout')
            ->assertOk();

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/auth/me')
            ->assertUnauthorized();
    }

    public function test_posts_crud_validation_and_ownership_authorization(): void
    {
        $this->getJson('/api/posts')->assertOk();
        $this->getJson('/api/posts/9999')->assertNotFound();

        $this->postJson('/api/posts', [
            'title'   => 'Artikel Tanpa Token',
            'content' => 'Isi artikel.',
        ])->assertUnauthorized();

        $budi = User::factory()->create();
        $andi = User::factory()->create();
        $budiToken = $budi->createToken('api-token')->plainTextToken;
        $andiToken = $andi->createToken('api-token')->plainTextToken;

        // Validasi gagal (422)
        $this->withHeader('Authorization', 'Bearer ' . $budiToken)
            ->postJson('/api/posts', [
                'title'   => '',
                'content' => 'Isi artikel.',
            ])->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);

        // Budi tambah post (201)
        $created = $this->withHeader('Authorization', 'Bearer ' . $budiToken)
            ->postJson('/api/posts', [
                'title'   => 'Artikel Milik Budi',
                'content' => 'Artikel ini dibuat oleh Budi menggunakan token.',
            ])->assertCreated()
            ->assertJsonPath('user_id', $budi->id);

        $postId = $created->json('id');

        $this->getJson("/api/posts/{$postId}")
            ->assertOk()
            ->assertJsonPath('title', 'Artikel Milik Budi');

        // Andi mencoba ubah & hapus post Budi -> 403
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer ' . $andiToken)
            ->patchJson("/api/posts/{$postId}", ['title' => 'Diubah oleh Andi'])
            ->assertForbidden();

        $this->withHeader('Authorization', 'Bearer ' . $andiToken)
            ->deleteJson("/api/posts/{$postId}")
            ->assertForbidden();

        // Budi ubah & hapus post sendiri -> 200
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer ' . $budiToken)
            ->patchJson("/api/posts/{$postId}", ['title' => 'Artikel Budi (Diperbarui)'])
            ->assertOk()
            ->assertJsonPath('title', 'Artikel Budi (Diperbarui)');

        $this->withHeader('Authorization', 'Bearer ' . $budiToken)
            ->deleteJson("/api/posts/{$postId}")
            ->assertOk();
    }

    public function test_post_file_upload_replace_remove_and_validation(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $token = $user->createToken('api-token')->plainTextToken;

        // Ekstensi tidak diizinkan (.ino) -> 422
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->post('/api/posts', [
                'title'   => 'Arduinio',
                'content' => 'nyoba arduino',
                'file'    => UploadedFile::fake()->create('Arduino.ino', 10, 'application/octet-stream'),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);

        // Ukuran > 5 MB -> 422
        $bigFile = str_repeat('a', 5200 * 1024);
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->post('/api/posts', [
                'title'   => 'File Besar',
                'content' => 'Lebih dari 5 MB',
                'file'    => UploadedFile::fake()->createWithContent('besar.txt', $bigFile),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);

        // Upload gambar valid -> 201
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $createRes = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->post('/api/posts', [
                'title'   => 'ini ada gambar',
                'content' => 'gambar dari gambarr',
                'file'    => UploadedFile::fake()->createWithContent('2.png', $tinyPng),
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('file_name', '2.png')
            ->assertJsonMissingPath('file_path');

        $post = Post::findOrFail($createRes->json('id'));
        $oldPath = $post->file_path;
        Storage::disk('local')->assertExists($oldPath);

        // Buka file via endpoint publik -> 200
        $this->get("/api/posts/{$post->id}/file")->assertOk();

        // Ganti file dengan POST + _method=PATCH -> 200
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->post("/api/posts/{$post->id}", [
                '_method' => 'PATCH',
                'title'   => 'gambar ganti',
                'content' => 'gambar harus ganti ya',
                'file'    => UploadedFile::fake()->createWithContent('proposal.png', $tinyPng),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('file_name', 'proposal.png');

        $post->refresh();
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($post->file_path);
        $newPath = $post->file_path;

        // Hapus lampiran via remove_file=true -> 200 & file_url null
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->patchJson("/api/posts/{$post->id}", ['remove_file' => true])
            ->assertOk()
            ->assertJsonPath('file_url', null);

        Storage::disk('local')->assertMissing($newPath);
    }

    public function test_cors_preflight_allows_frontend_origin(): void
    {
        $this->options('/api/posts', [], [
            'Origin'                        => 'http://localhost:5173',
            'Access-Control-Request-Method' => 'GET',
        ])->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');
    }
}
