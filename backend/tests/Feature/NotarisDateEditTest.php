<?php
namespace Tests\Feature;
use App\Http\Controllers\PembuatanNomor;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
class NotarisDateEditTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite', ['driver'=>'sqlite','database'=>':memory:','prefix'=>'']);
        DB::purge('sqlite');
        Schema::create('buku_notaris', function(Blueprint $t) {
            $t->string('id_buku_notaris')->primary(); $t->string('id_user'); $t->string('id_akta');
            $t->string('judul_pekerjaan'); $t->date('tgl_akta'); $t->integer('no_akta'); $t->timestamps();
        });
        Schema::create('daftar_aktas', fn(Blueprint $t)=>$t->string('id_akta')->primary());
        Schema::create('users', function(Blueprint $t) { $t->string('id_user')->primary(); });
        Schema::create('penghadap_notaris', function(Blueprint $t) { $t->string('id_buku_notaris'); });
        DB::table('users')->insert(['id_user'=>'OWNER']);
        DB::table('daftar_aktas')->insert(['id_akta'=>'AKTA']);
        DB::table('buku_notaris')->insert(['id_buku_notaris'=>'BOOK','id_user'=>'OWNER','id_akta'=>'AKTA','judul_pekerjaan'=>'Awal','tgl_akta'=>'2026-11-30','no_akta'=>30]);
    }
    private function save(string $role, string $date)
    {
        $user=new User(); $user->forceFill(['id'=>1,'id_user'=>'OWNER','level_user'=>$role]); $this->actingAs($user);
        $r=Request::create('/', 'POST', ['data_buku'=>['id_buku_notaris'=>'BOOK','jenis_akta'=>'AKTA','judul_pekerjaan'=>'Diubah','tgl_akta'=>$date,'nama_asisten'=>'OWNER'],'penghadap'=>[]]);
        $r->setUserResolver(fn()=>$user);
        return (new PembuatanNomor())->SimpanNomorNotaris($r);
    }
    public function test_assistant_cannot_change_date_even_with_forged_payload(): void
    {
        foreach(['2026-11-29','2026-12-01'] as $date) {
            $response=$this->save('Asisten',$date);
            $this->assertSame(403,$response->getStatusCode());
            $this->assertSame('2026-11-30',DB::table('buku_notaris')->value('tgl_akta'));
            $this->assertSame('Awal',DB::table('buku_notaris')->value('judul_pekerjaan'));
        }
    }
    public function test_assistant_can_edit_other_fields_with_original_date(): void
    {
        $this->assertSame(200,$this->save('Asisten','2026-11-30')->getStatusCode());
        $this->assertSame('Diubah',DB::table('buku_notaris')->value('judul_pekerjaan'));
        $this->assertSame(30,DB::table('buku_notaris')->value('no_akta'));
    }
    public function test_admins_retain_date_edit_permission(): void
    {
        foreach(['Admin','Super Admin'] as $role) {
            $this->assertSame(200,$this->save($role,'2026-11-29')->getStatusCode());
            $this->assertSame('2026-11-29',DB::table('buku_notaris')->value('tgl_akta'));
        }
    }
}