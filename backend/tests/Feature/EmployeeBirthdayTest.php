<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmployeeBirthdayTest extends TestCase
{
    private array $photoFiles = [];
    protected function setUp(): void
    {
        parent::setUp(); $this->withHeader('Accept', 'application/json');
        config()->set('database.default', 'sqlite'); config()->set('database.connections.sqlite', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']); DB::purge('sqlite');
        Schema::create('users', function (Blueprint $t) { $t->id(); $t->string('id_user')->unique(); $t->string('nama_lengkap'); $t->string('level_user'); $t->string('email')->nullable(); $t->string('username')->nullable(); $t->string('phone')->nullable(); $t->string('foto')->nullable(); $t->string('status')->nullable(); $t->boolean('login_otp_enabled')->default(false); $t->string('password')->nullable(); $t->timestamps(); });
        Schema::create('roles', function (Blueprint $t) { $t->id(); $t->string('name'); });
        Schema::create('user_roles', function (Blueprint $t) { $t->unsignedBigInteger('user_id'); $t->unsignedBigInteger('role_id'); });
        Schema::create('role_changes', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('user_id'); $t->unsignedBigInteger('actor_id'); $t->json('before_roles'); $t->json('after_roles'); $t->timestamp('created_at'); });
        foreach (['Super Admin', 'Admin', 'Asisten', 'Arsip'] as $role) DB::table('roles')->insert(['name' => $role]);
        require_once database_path('migrations/2026_12_09_090000_create_login_appearances_table.php'); (new \CreateLoginAppearancesTable())->up();
        require_once database_path('migrations/2026_12_09_120000_add_employee_birthdays_and_login_collage.php'); (new \AddEmployeeBirthdaysAndLoginCollage())->up();
        Carbon::setTestNow(Carbon::parse('2026-12-09 12:00:00', 'Asia/Jakarta'));
    }
    protected function tearDown(): void { Carbon::setTestNow(); foreach ($this->photoFiles as $file) if (is_file($file)) unlink($file); parent::tearDown(); }
    private function employee(string $code, string $role = 'Asisten', ?string $birthday = '1990-12-09'): User
    {
        return User::create(['id_user' => $code, 'nama_lengkap' => 'Karyawan '.$code, 'email' => $code.'@example.test', 'phone' => '0800000000', 'level_user' => $role, 'birth_date' => $birthday]);
    }
    public function test_birthdays_include_every_level_but_no_private_birth_details_or_inactive_staff(): void
    {
        foreach (['Asisten', 'Admin', 'Super Admin', 'Arsip', 'Notaris'] as $i => $role) $this->employee((string)$i, $role);
        $this->employee('tomorrow', 'Asisten', '1991-12-10'); $this->employee('unknown', 'Asisten', null);
        $inactive = $this->employee('inactive'); DB::table('users')->where('id', $inactive->id)->update(['status' => 'nonaktif']);
        $response = $this->getJson('/api/public/birthdays')->assertOk()->assertJsonPath('data.date', '2026-12-09')->assertJsonCount(5, 'data.people');
        foreach ($response->json('data.people') as $person) $this->assertSame(['name', 'photo_path'], array_keys($person));
        $this->assertStringNotContainsString('1990', $response->getContent()); $this->assertStringNotContainsString('email', $response->getContent());
        $this->assertSame('2026-12-10T00:00:00+07:00', $response->json('data.expires_at'));
    }
    public function test_jakarta_midnight_and_leap_day(): void
    {
        $this->employee('today'); $this->employee('tomorrow', 'Admin', '1985-12-10'); $this->employee('leap', 'Notaris', '1980-02-29');
        Carbon::setTestNow(Carbon::parse('2026-12-09 17:01:00', 'UTC'));
        $this->getJson('/api/public/birthdays')->assertJsonPath('data.date', '2026-12-10')->assertJsonPath('data.people.0.name', 'Karyawan tomorrow')->assertJsonCount(1, 'data.people');
        Carbon::setTestNow(Carbon::parse('2027-02-28 10:00:00', 'Asia/Jakarta')); $this->getJson('/api/public/birthdays')->assertJsonCount(0, 'data.people');
        Carbon::setTestNow(Carbon::parse('2028-02-29 10:00:00', 'Asia/Jakarta')); $this->getJson('/api/public/birthdays')->assertJsonPath('data.people.0.name', 'Karyawan leap');
    }
    public function test_only_super_admin_can_save_dates_for_any_employee_level_and_remove_dates(): void
    {
        $admin = $this->employee('admin', 'Admin'); $owner = $this->employee('owner'); $notary = $this->employee('notary', 'Notaris', null);
        $this->postJson('/api/auth/user/UpdateBirthDate', ['id_user' => 'notary', 'birth_date' => '1980-05-20'])->assertUnauthorized();
        $this->actingAs($owner)->postJson('/api/auth/user/UpdateBirthDate', ['id_user' => 'owner', 'birth_date' => null])->assertForbidden();
        $this->actingAs($owner)->postJson('/api/auth/user/SaveAccount', ['birth_date' => '1980-01-01'])->assertForbidden();
        $this->assertSame('1990-12-09', $owner->fresh()->birth_date);
        $this->actingAs($admin)->postJson('/api/auth/user/UpdateBirthDate', ['id_user' => 'notary', 'birth_date' => '1980-05-20'])->assertForbidden();
        $admin->level_user = 'Super Admin'; $admin->save(); $this->actingAs($admin)->postJson('/api/auth/user/UpdateBirthDate', ['id_user' => 'notary', 'birth_date' => '1980-05-20'])->assertOk();
        $this->assertSame('Notaris', $notary->fresh()->level_user);
        $this->actingAs($admin)->postJson('/api/auth/user/UpdateBirthDate', ['id_user' => 'notary', 'birth_date' => null])->assertOk(); $this->assertNull($notary->fresh()->birth_date);
        $this->actingAs($admin)->postJson('/api/auth/user/UpdateBirthDate', ['id_user' => 'owner', 'birth_date' => '2026-12-10'])->assertStatus(422);
        $this->actingAs($admin)->postJson('/api/auth/user/UpdateBirthDate', ['id_user' => 'owner', 'birth_date' => '2026-02-30'])->assertStatus(422);
    }
    public function test_account_editor_saves_dates_without_leaking_them_in_regular_user_payloads(): void
    {
        $admin = $this->employee('admin', 'Admin'); $owner = $this->employee('owner');
        $payload = ['id_user' => 'owner', 'nama_lengkap' => $owner->nama_lengkap, 'email' => $owner->email, 'phone' => $owner->phone, 'level_user' => 'Asisten', 'birth_date' => '1985-04-03'];
        $this->actingAs($admin)->postJson('/api/auth/user/SaveAccount', $payload)->assertForbidden(); $this->assertSame('1990-12-09', $owner->fresh()->birth_date);
        $admin->level_user = 'Super Admin'; $admin->save();
        $this->actingAs($admin)->postJson('/api/auth/user/SaveAccount', $payload)->assertOk(); $this->assertSame('1985-04-03', $owner->fresh()->birth_date);
        unset($payload['birth_date']); $admin->level_user = 'Admin'; $admin->save(); $this->actingAs($admin)->postJson('/api/auth/user/SaveAccount', $payload)->assertOk(); $this->assertSame('1985-04-03', $owner->fresh()->birth_date);
        $rows = $this->actingAs($admin)->getJson('/api/auth/user/DataUser')->assertOk()->json('data'); $this->assertSame('1985-04-03', collect($rows)->firstWhere('id_user', 'owner')['birth_date']);
        $this->actingAs($owner)->getJson('/api/auth/user/DataUser')->assertJsonMissingPath('data.0.birth_date');
        $this->actingAs($owner)->getJson('/api/auth/user')->assertJsonMissingPath('birth_date');
    }
    public function test_photo_only_available_on_actual_birthday_and_unknown_photo_tokens_fail(): void
    {
        $owner = $this->employee('owner'); $name = 'birthday-test-'.Str::uuid().'.png'; $path = public_path('foto/'.$name);
        if (!is_dir(dirname($path))) mkdir(dirname($path), 0777, true); $uploaded = UploadedFile::fake()->image('profile.png', 80, 80); copy($uploaded->getRealPath(), $path); $this->photoFiles[] = $path;
        DB::table('users')->where('id', $owner->id)->update(['foto' => $name]);
        $response = $this->getJson('/api/public/birthdays')->assertOk(); $photo = '/api'.$response->json('data.people.0.photo_path');
        $this->get($photo)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        Carbon::setTestNow(Carbon::parse('2026-12-10 00:00:01', 'Asia/Jakarta')); $this->get($photo)->assertNotFound();
        $this->get('/api/public/birthdays/photo/'.str_repeat('a',64))->assertNotFound();
    }
    public function test_uploaded_photo_is_persisted_and_returned_on_fresh_login(): void
    {
        Schema::create('personal_access_tokens', function (Blueprint $t) {
            $t->id(); $t->morphs('tokenable'); $t->string('name'); $t->string('token', 64)->unique();
            $t->text('abilities')->nullable(); $t->timestamp('last_used_at')->nullable(); $t->timestamps();
        });
        $owner = $this->employee('photo-owner');
        $owner->update(['password' => \Illuminate\Support\Facades\Hash::make('test-only-password')]);
        $response = $this->actingAs($owner)->post('/api/auth/user/UploadFoto', [
            'file' => UploadedFile::fake()->image('profile.png', 80, 80),
        ])->assertOk();
        $name = $response->json('data.foto');
        $this->photoFiles[] = public_path('foto/'.$name);
        $this->assertNotEmpty($name);
        $this->assertFileExists(public_path('foto/'.$name));
        $this->assertSame($name, $owner->fresh()->foto);
        $login = app(\App\Services\AuthService::class)->signIn($owner->email, 'test-only-password');
        $this->assertSame($name, $login['foto']);
        $this->assertNotEmpty($login['access_token']);
    }

    public function test_calendar_is_authenticated_and_hides_birth_year(): void
    {
        $owner = $this->employee('calendar');
        $this->getJson('/api/calendar-birthdays')->assertUnauthorized();
        $response = $this->actingAs($owner)->getJson('/api/calendar-birthdays')->assertOk()
            ->assertJsonPath('data.0.month', 12)->assertJsonPath('data.0.day', 9);
        $this->assertSame(['id', 'name', 'month', 'day'], array_keys($response->json('data.0')));
        $this->assertStringNotContainsString('1990', $response->getContent());
    }
    public function test_morning_greetings_are_deduplicated_and_dry_run_never_sends(): void
    {
        require_once database_path('migrations/2026_12_10_070000_create_birthday_greetings_table.php'); (new \CreateBirthdayGreetingsTable())->up();
        $owner = $this->employee('greeting'); $this->employee('tomorrow', 'Admin', '1991-12-10');
        $inactive = $this->employee('inactive'); DB::table('users')->where('id', $inactive->id)->update(['status' => 'nonaktif']);
        $client = \Mockery::mock(\App\Services\Waha\WahaClient::class);
        $client->shouldReceive('sendMessage')->once()->with($owner->phone, \Mockery::on(fn($message) => str_contains($message, $owner->nama_lengkap)),
            ['source' => 'employee.birthday', 'recipient_user_id' => $owner->id])->andReturn(['success' => true]);
        $this->app->instance(\App\Services\Waha\WahaClient::class, $client);
        Carbon::setTestNow(Carbon::parse('2026-12-09 06:59:00', 'Asia/Jakarta'));
        $this->artisan('birthdays:send-greetings')->assertExitCode(0);
        Carbon::setTestNow(Carbon::parse('2026-12-09 07:00:00', 'Asia/Jakarta'));
        $this->artisan('birthdays:send-greetings', ['--dry-run' => true])->assertExitCode(0);
        $this->assertSame(0, DB::table('birthday_greetings')->count());
        $this->artisan('birthdays:send-greetings')->assertExitCode(0);
        Carbon::setTestNow(Carbon::parse('2026-12-09 07:05:00', 'Asia/Jakarta'));
        $this->artisan('birthdays:send-greetings')->assertExitCode(0);
        $this->assertSame('sent', DB::table('birthday_greetings')->value('status'));
        $this->assertSame(1, DB::table('birthday_greetings')->count());
    }
    public function test_uncertain_delivery_is_not_sent_twice(): void
    {
        require_once database_path('migrations/2026_12_10_070000_create_birthday_greetings_table.php'); (new \CreateBirthdayGreetingsTable())->up();
        $this->employee('failed'); Carbon::setTestNow(Carbon::parse('2026-12-09 08:00:00', 'Asia/Jakarta'));
        $client = \Mockery::mock(\App\Services\Waha\WahaClient::class);
        $client->shouldReceive('sendMessage')->once()->andThrow(new \RuntimeException('Timeout'));
        $this->app->instance(\App\Services\Waha\WahaClient::class, $client);
        $this->artisan('birthdays:send-greetings')->assertExitCode(1);
        $this->artisan('birthdays:send-greetings')->assertExitCode(0);
        $this->assertSame('failed', DB::table('birthday_greetings')->value('status'));
    }

}