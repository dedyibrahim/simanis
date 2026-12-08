<?php
namespace Tests\Feature;
use App\Http\Controllers\PembuatanNomor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;
class SuratDateEditTest extends TestCase
{
    private const BOOKS = [['Notaris','buku_surat_notaris','id_surat_notaris'],['PPAT','buku_surat_ppats','id_surat_ppat']];
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.default','sqlite');
        config()->set('database.connections.sqlite',['driver'=>'sqlite','database'=>':memory:','prefix'=>'']);DB::purge('sqlite');
        Schema::create('users',function(Blueprint $t){$t->string('id_user');$t->string('nama_lengkap');});
        Schema::create('data_clients',function(Blueprint $t){$t->string('id_client');$t->string('nama_client');});
        DB::table('users')->insert(['id_user'=>'OWNER','nama_lengkap'=>'Asisten Contoh']);
        DB::table('data_clients')->insert(['id_client'=>'CLIENT','nama_client'=>'Client Contoh']);
        foreach(self::BOOKS as [$module,$table,$key]){
            Schema::create($table,function(Blueprint $t)use($key){$t->string($key)->primary();$t->string('id_client');$t->string('pengirim');$t->string('keterangan')->nullable();$t->string('file')->nullable();$t->integer('no_surat');$t->timestamps();});
            DB::table($table)->insert([$key=>'BOOK','id_client'=>'CLIENT','pengirim'=>'OWNER','keterangan'=>'Asal','file'=>'surat.pdf','no_surat'=>272,'created_at'=>'2026-12-08 10:23:45','updated_at'=>'2026-12-08 10:23:45']);
        }
    }
    private function request(string $key,string $role,array $dates=[]): Request
    {
        $r=Request::create('/','POST',array_merge([$key=>'BOOK','id_client'=>'CLIENT','pengirim'=>'OWNER','keterangan'=>'Edit','no_surat'=>999],$dates));
        $r->setUserResolver(fn()=>(object)['id_user'=>'OWNER','level_user'=>$role]);return $r;
    }
    public function test_admins_can_change_date_and_period_without_changing_sequence_sender_attachment_or_time(): void
    {
        foreach(self::BOOKS as [$module,$table,$key]) foreach(['Admin','Super Admin','SuperAdmin'] as $role){
            $r=$this->request($key,$role,['tgl_dibuat'=>'2026-11-30']);
            $response=(new PembuatanNomor())->{'SimpanNomorSurat'.$module}($r);
            $this->assertSame(200,$response->getStatusCode());
            $row=DB::table($table)->first();
            $this->assertSame('2026-11-30 10:23:45',$row->created_at);
            $this->assertSame(272,$row->no_surat);$this->assertSame('OWNER',$row->pengirim);$this->assertSame('surat.pdf',$row->file);
            $this->assertSame(0,DB::table($table)->whereMonth('created_at',12)->count());
            $this->assertSame(1,DB::table($table)->whereMonth('created_at',11)->count());
            $edit=(new PembuatanNomor())->{'EditSurat'.$module}($r);
            $this->assertSame('2026-11-30 10:23:45',json_decode($edit->getContent(),true)['data']['created_at']);
            $display=(new PembuatanNomor())->{'ProsesNomorSurat'.$module}($row->no_surat,$row->created_at,$row->keterangan);
            $this->assertStringContainsString('/XI/2026',$display);
        }
    }
    public function test_assistant_cannot_change_date_even_for_own_letter(): void
    {
        foreach(self::BOOKS as [$module,$table,$key]){
            try{(new PembuatanNomor())->{'SimpanNomorSurat'.$module}($this->request($key,'Asisten',['tgl_dibuat'=>'2026-11-30']));$this->fail('Expected forbidden');}
            catch(HttpException $e){$this->assertSame(403,$e->getStatusCode());}
            $this->assertSame('2026-12-08 10:23:45',DB::table($table)->value('created_at'));
            $this->assertSame('Asal',DB::table($table)->value('keterangan'));
        }
    }
    public function test_normal_edit_without_date_retains_original_timestamp(): void
    {
        foreach(self::BOOKS as [$module,$table,$key])foreach(['Admin','Asisten'] as $role){
            $response=(new PembuatanNomor())->{'SimpanNomorSurat'.$module}($this->request($key,$role));
            $this->assertSame(200,$response->getStatusCode());
            $this->assertSame('2026-12-08 10:23:45',DB::table($table)->value('created_at'));
            $this->assertSame('Edit',DB::table($table)->value('keterangan'));
        }
    }
    public function test_invalid_dates_fail_before_any_changes(): void
    {
        foreach(self::BOOKS as [$module,$table,$key]) foreach(['','2026-02-30','08/12/2026'] as $date){
            try{(new PembuatanNomor())->{'SimpanNomorSurat'.$module}($this->request($key,'Admin',['tgl_dibuat'=>$date]));$this->fail('Expected validation error');}
            catch(ValidationException $e){$this->assertArrayHasKey('tgl_dibuat',$e->errors());}
            $this->assertSame('2026-12-08 10:23:45',DB::table($table)->value('created_at'));
            $this->assertSame('Asal',DB::table($table)->value('keterangan'));
        }
    }
}
