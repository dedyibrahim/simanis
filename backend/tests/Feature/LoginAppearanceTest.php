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
        Schema::create('users', function (Blueprint $table) { $table->id(); });
        require_once database_path('migrations/2026_12_09_120000_add_employee_birthdays_and_login_collage.php');
        (new \AddEmployeeBirthdaysAndLoginCollage())->up();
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
    public function test_collage_upload_order_removal_and_transactional_validation(): void
    {
        $this->actingAs($this->actor('Admin'));
        $first=$this->post('/api/auth/login-appearance',$this->payload()+['gallery_mode'=>true,'photos'=>[UploadedFile::fake()->image('one.png',120,80),UploadedFile::fake()->image('two.png',80,120)],'photo_order'=>['new:1','new:0'],'new_positions'=>['top','bottom']])->assertOk()->assertJsonCount(2,'data.photos');
        $photos=$first->json('data.photos');$this->assertSame('bottom',$photos[0]['position']);$this->assertSame('top',$photos[1]['position']);
        $this->get('/api'.$photos[0]['path'])->assertOk();
        $updated=$this->post('/api/auth/login-appearance',$this->payload()+['gallery_mode'=>true,'keep_photos'=>[$photos[0]['id']],'photos'=>[UploadedFile::fake()->image('three.png',120,120)],'photo_order'=>['new:0',$photos[0]['id']]])->assertOk()->assertJsonCount(2,'data.photos');
        $this->assertSame($photos[0]['id'],$updated->json('data.photos.1.id'));$this->get('/api'.$photos[1]['path'])->assertNotFound();
        $this->postJson('/api/auth/login-appearance',$this->payload()+['gallery_mode'=>true,'keep_photos'=>[str_repeat('a',8).'-aaaa-aaaa-aaaa-'.str_repeat('a',12)]])->assertStatus(422);
        $this->assertSame(2,DB::table('login_appearance_photos')->count());
        $this->post('/api/auth/login-appearance',$this->payload()+['photos'=>array_map(fn($i)=>UploadedFile::fake()->image('photo'.$i.'.png'),range(1,5))])->assertOk()->assertJsonCount(7,'data.photos');
        $this->assertSame(7,DB::table('login_appearance_photos')->count());
        $this->postJson('/api/auth/login-appearance',$this->payload()+['gallery_mode'=>true])->assertOk()->assertJsonCount(0,'data.photos')->assertJsonPath('data.photo_path',null);
    }
    public function test_invalid_collage_order_rolls_back_replacement(): void
    {
        $this->actingAs($this->actor('Admin'));
        $first=$this->post('/api/auth/login-appearance',$this->payload()+['photo'=>UploadedFile::fake()->image('one.png')])->assertOk();
        $this->post('/api/auth/login-appearance',$this->payload()+['gallery_mode'=>true,'photos'=>[UploadedFile::fake()->image('replacement.png')],'photo_order'=>['new:5']])->assertStatus(422);
        $this->get('/api'.$first->json('data.photo_path'))->assertOk();$this->assertSame(1,DB::table('login_appearance_photos')->count());
    }
    public function test_migration_preserves_existing_single_photo_as_first_collage_tile(): void
    {
        (new \AddEmployeeBirthdaysAndLoginCollage())->down();
        $file=UploadedFile::fake()->image('legacy.png',120,80);$bytes=file_get_contents($file->getRealPath());$hash=hash('sha256',$bytes);
        DB::table('login_appearances')->insert($this->payload()+['id'=>1,'image_data'=>base64_encode($bytes),'image_mime'=>'image/png','image_hash'=>$hash,'created_at'=>now(),'updated_at'=>now()]);
        (new \AddEmployeeBirthdaysAndLoginCollage())->up();
        $this->getJson('/api/public/login-appearance')->assertOk()->assertJsonCount(1,'data.photos')->assertJsonPath('data.photos.0.path','/public/login-appearance/photo/'.$hash)->assertJsonPath('data.photos.0.position','top');
        $this->get('/api/public/login-appearance/photo/'.$hash)->assertOk();
    }
    public function test_incremental_upload_preserves_photos_and_focus_and_is_idempotent(): void
    {
        $this->actingAs($this->actor('Admin'));
        $first = $this->post('/api/auth/login-appearance', $this->payload()+['photo'=>UploadedFile::fake()->image('first.png'),'new_positions'=>['bottom']])->assertOk();
        $id = (string) \Illuminate\Support\Str::uuid(); $file = UploadedFile::fake()->image('new.png',80,80);
        $bytes = file_get_contents($file->getRealPath());
        foreach (range(1,2) as $attempt) {
            $copy = UploadedFile::fake()->createWithContent('new.png', $bytes);
            $this->post('/api/auth/login-appearance', $this->payload()+['append_mode'=>true,'upload_id'=>$id,'photos'=>[$copy],'new_positions'=>['top']])->assertOk()->assertJsonCount(2,'data.photos');
        }
        $this->assertSame('bottom', DB::table('login_appearance_photos')->where('id',$first->json('data.photos.0.id'))->value('position'));
        $this->post('/api/auth/login-appearance',$this->payload()+['append_mode'=>true,'upload_id'=>$id,'photos'=>[UploadedFile::fake()->image('other.png',90,90)]])->assertStatus(422);
        $this->assertSame(2,DB::table('login_appearance_photos')->count());
    }
    public function test_large_gallery_order_can_be_saved_as_json_without_photo_count_limit(): void
    {
        $this->actingAs($this->actor('Admin')); $ids=[];
        foreach(range(0,299) as $index){$id=(string) \Illuminate\Support\Str::uuid();$ids[]=$id;DB::table('login_appearance_photos')->insert(['id'=>$id,'image_data'=>base64_encode('fixture'),'image_mime'=>'image/png','image_hash'=>hash('sha256',(string)$index),'position'=>'center','sort_order'=>$index,'created_at'=>now(),'updated_at'=>now()]);}
        $ids=array_reverse($ids);
        $this->postJson('/api/auth/login-appearance',$this->payload()+['gallery_mode'=>true,'keep_photos'=>$ids,'photo_order'=>$ids])->assertOk()->assertJsonCount(300,'data.photos')->assertJsonPath('data.photos.0.id',$ids[0]);
        $this->assertSame(299,(int)DB::table('login_appearance_photos')->where('id',$ids[299])->value('sort_order'));
    }

}