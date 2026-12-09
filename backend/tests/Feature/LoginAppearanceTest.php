<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LoginAppearanceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withHeader('Accept', 'application/json');
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        DB::purge('sqlite');
        require_once database_path('migrations/2026_12_09_090000_create_login_appearances_table.php');
        (new \CreateLoginAppearancesTable())->up();
    }

    private function actor(string $role): User
    {
        return new User(['id_user' => 'TEST', 'nama_lengkap' => 'Contoh', 'level_user' => $role]);
    }

    private function payload(): array
    {
        return ['heading' => "Tim kantor,\nsatu ruang kerja.", 'description' => 'Pekerjaan Notaris dan PPAT.', 'caption' => 'Bersama melayani.', 'position' => 'top'];
    }

    public function test_public_default_and_unauthorized_write(): void
    {
        $this->getJson('/api/public/login-appearance')->assertOk()->assertJsonPath('data.photo_path', null)->assertJsonMissingPath('data.image_data');
        $this->postJson('/api/auth/login-appearance', $this->payload())->assertUnauthorized();
        foreach (['Asisten', 'Arsip'] as $role) $this->actingAs($this->actor($role))->postJson('/api/auth/login-appearance', $this->payload())->assertForbidden();
        $this->assertSame(0, DB::table('login_appearances')->count());
    }

    public function test_admin_upload_is_publicly_viewable_cacheable_and_survives_text_edits(): void
    {
        $this->actingAs($this->actor('Admin'));
        $response = $this->post('/api/auth/login-appearance', $this->payload() + ['photo' => UploadedFile::fake()->image('team.png', 640, 480)]);
        $response->assertOk()->assertJsonPath('data.position', 'top')->assertJsonMissingPath('data.image_data')->assertJsonMissingPath('data.updated_by');
        $path = '/api'.$response->json('data.photo_path');
        $photo = $this->get($path)->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertGreaterThan(100, strlen($photo->getContent()));
        $this->get($path, ['If-None-Match' => $photo->headers->get('ETag')])->assertStatus(304);
        $this->actingAs($this->actor('Super Admin'))->postJson('/api/auth/login-appearance', array_merge($this->payload(), ['heading' => 'Pesan baru']))->assertOk()->assertJsonPath('data.photo_path', substr($path, 4));
        $this->get($path)->assertOk();
        $this->assertSame(1, DB::table('login_appearances')->count());
    }

    public function test_restore_default_removes_previous_photo_and_preserves_copy(): void
    {
        $this->actingAs($this->actor('Super Admin'));
        $first = $this->post('/api/auth/login-appearance', $this->payload() + ['photo' => UploadedFile::fake()->image('team.jpg')])->assertOk();
        $this->postJson('/api/auth/login-appearance', $this->payload() + ['remove_photo' => true])->assertOk()->assertJsonPath('data.photo_path', null)->assertJsonPath('data.heading', $this->payload()['heading']);
        $this->get('/api'.$first->json('data.photo_path'))->assertNotFound();
        $this->assertNull(DB::table('login_appearances')->value('image_data'));
    }

    public function test_invalid_image_size_type_position_and_conflicting_actions_are_rejected(): void
    {
        $this->actingAs($this->actor('Admin'));
        $this->post('/api/auth/login-appearance', $this->payload() + ['photo' => UploadedFile::fake()->create('script.svg', 1, 'image/svg+xml')])->assertStatus(422);
        $this->post('/api/auth/login-appearance', $this->payload() + ['photo' => UploadedFile::fake()->image('large.jpg')->size(2049)])->assertStatus(422);
        $this->post('/api/auth/login-appearance', $this->payload() + ['photo' => UploadedFile::fake()->image('wide.png', 6001, 1)])->assertStatus(422);
        $this->post('/api/auth/login-appearance', $this->payload() + ['photo' => UploadedFile::fake()->image('team.png'), 'remove_photo' => true])->assertStatus(422);
        $this->postJson('/api/auth/login-appearance', array_merge($this->payload(), ['position' => 'invalid']))->assertStatus(422);
        $this->assertSame(0, DB::table('login_appearances')->count());
    }
}