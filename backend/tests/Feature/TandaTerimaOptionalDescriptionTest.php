<?php
namespace Tests\Feature;
use App\Http\Controllers\TandaTerimaController;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
class TandaTerimaOptionalDescriptionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.default','sqlite');
        config()->set('database.connections.sqlite',['driver'=>'sqlite','database'=>':memory:','prefix'=>'']);
        DB::purge('sqlite');
        Schema::create('tanda_terima',function(Blueprint $t){
            $t->increments('id');
            foreach(['nomor_tanda_terima','nama_pengirim','nama_penerima','up_penerima','pembuat','keterangan_tanda_terima','status','lokasi'] as $field) $t->string($field);
            $t->timestamps();
        });
        Schema::create('isi_diterima',function(Blueprint $t){$t->increments('id');$t->unsignedInteger('tanda_terima_id');$t->string('isi_diterima');$t->timestamps();});
        $user=new User();$user->forceFill(['id'=>1,'id_user'=>'TEST']);$this->actingAs($user);
    }
    private function payload(): array
    {
        return ['nama_pengirim'=>'Pengirim Contoh','nama_penerima'=>'Penerima Contoh','up_penerima'=>'UP Contoh','status'=>'Keluar','lokasi'=>'Kantor','tgl_terima'=>'2026-12-03','isi_diterimas'=>[['isi_diterima'=>'Dokumen contoh']]];
    }
    public function test_store_and_update_accept_missing_null_and_empty_descriptions(): void
    {
        foreach([[],['keterangan_tanda_terima'=>null],['keterangan_tanda_terima'=>'']] as $description){
            $request=Request::create('/','POST',array_merge($this->payload(),$description));
            $response=(new TandaTerimaController())->store($request);
            $this->assertSame(201,$response->getStatusCode());
            $id=$response->getData()->id;
            $this->assertSame('',DB::table('tanda_terima')->where('id',$id)->value('keterangan_tanda_terima'));
            DB::table('tanda_terima')->where('id',$id)->update(['keterangan_tanda_terima'=>'Keterangan lama']);
            $response=(new TandaTerimaController())->update($request,$id);
            $this->assertSame(200,$response->getStatusCode());
            $this->assertSame('',DB::table('tanda_terima')->where('id',$id)->value('keterangan_tanda_terima'));
            $this->assertSame(1,DB::table('isi_diterima')->where('tanda_terima_id',$id)->count());
        }
    }
    public function test_filled_description_is_preserved(): void
    {
        $request=Request::create('/','POST',array_merge($this->payload(),['keterangan_tanda_terima'=>'Keterangan contoh']));
        $response=(new TandaTerimaController())->store($request);$id=$response->getData()->id;
        (new TandaTerimaController())->update($request,$id);
        $this->assertSame('Keterangan contoh',DB::table('tanda_terima')->where('id',$id)->value('keterangan_tanda_terima'));
    }
}