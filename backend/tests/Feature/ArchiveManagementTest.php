<?php
namespace Tests\Feature;
use App\Models\User;
use App\Services\ArchiveService;
use App\Services\UserRoleService;
use App\Http\Controllers\ArchiveController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;
class ArchiveManagementTest extends TestCase
{
    private User $admin; private User $owner; private User $other; private User $archivist; private ArchiveService $service;
    protected function setUp(): void
    {
        parent::setUp();config()->set('database.default','sqlite');config()->set('database.connections.sqlite',['driver'=>'sqlite','database'=>':memory:','prefix'=>'']);DB::purge('sqlite');
        Schema::create('users',function(Blueprint $t){$t->id();$t->string('id_user')->unique();$t->string('nama_lengkap');$t->string('level_user');$t->string('email')->nullable();$t->string('username')->nullable();$t->string('phone')->nullable();$t->boolean('login_otp_enabled')->default(false);$t->string('password')->nullable();$t->timestamps();});
        $this->admin=User::create(['id_user'=>'ADMIN','nama_lengkap'=>'Admin Contoh','level_user'=>'Super Admin']);
        $this->owner=User::create(['id_user'=>'OWNER','nama_lengkap'=>'Pemilik Contoh','level_user'=>'Asisten']);
        $this->other=User::create(['id_user'=>'OTHER','nama_lengkap'=>'Asisten Lain','level_user'=>'Asisten']);
        $this->archivist=User::create(['id_user'=>'ARCHIVE','nama_lengkap'=>'Petugas Arsip','level_user'=>'Arsip']);
        Schema::create('daftar_aktas',function(Blueprint $t){$t->string('id_akta')->primary();$t->string('nama_akta');});DB::table('daftar_aktas')->insert(['id_akta'=>'AKTA','nama_akta'=>'Akta Contoh']);
        Schema::create('data_clients',function(Blueprint $t){$t->string('id_client');$t->string('nama_client');$t->string('nama_folder');});
        foreach(ArchiveService::BOOKS as $kind=>[$table,$key,$date,$people,$docs]){
            Schema::create($table,function(Blueprint $t)use($key,$date,$kind){$t->string($key)->primary();$t->string('id_user');$t->string('id_akta');$t->integer('no_akta');$t->date($date);if($kind==='notaris')$t->string('judul_pekerjaan');$t->timestamps();});
            for($i=1;$i<=3;$i++)DB::table($table)->insert([$key=>strtoupper($kind).$i,'id_user'=>'OWNER','id_akta'=>'AKTA','no_akta'=>$i,$date=>$i===3?'2027-01-02':'2026-12-08']+($kind==='notaris'?['judul_pekerjaan'=>'Akta Contoh '.$i]:[]));
            Schema::create($people,function(Blueprint $t)use($key,$kind){$t->string($key);$t->string('id_client');$t->string('id_mewakili')->nullable();$t->string($kind==='ppat'?'status_kedudukan':'kedudukan');});
            Schema::create($docs,function(Blueprint $t)use($key){$t->string($key);$t->string('nama_dokumen');$t->string('nama_berkas');});
        }
        Schema::create('peminjaman_minutas',function(Blueprint $t){$t->id();$t->string('no_akta');$t->string('no_bundle')->nullable();$t->string('nama_peminjam');$t->string('keperluan')->nullable();$t->date('tanggal_pinjam');$t->date('tanggal_kembali');$t->string('status');$t->unsignedBigInteger('created_by');$t->unsignedBigInteger('updated_by')->nullable();$t->boolean('is_terlambat')->default(false);$t->timestamps();});
        require_once database_path('migrations/2026_12_08_160000_create_archive_management_and_user_roles.php');(new \CreateArchiveManagementAndUserRoles())->up();$this->service=new ArchiveService();
    }
    private function initialized(): void {foreach(['notaris','ppat'] as $kind)$this->service->setSequence($this->admin,$kind,599);}
    private function records(string $kind,array $numbers=[1,2],bool $initial=false): array
    {
        $ids=array_map(fn($n)=>strtoupper($kind).$n,$numbers);$records=$this->service->submit($initial?$this->archivist:$this->owner,$kind,$ids,$initial,'Dokumen contoh');if(!$initial)$this->service->receive($this->archivist,$records,'received','Diperiksa fisik');return $records;
    }
    private function expectHttp(int $status,callable $call): void {try{$call();$this->fail('Expected HTTP '.$status);}catch(HttpException $e){$this->assertSame($status,$e->getStatusCode());}}
    public function test_role_backfill_and_self_receipt_with_combined_roles(): void
    {
        $this->assertSame(['Asisten'],$this->owner->roles);
        $roles=new UserRoleService();$roles->sync($this->owner,['Asisten','Arsip'],$this->admin,['Asisten']);
        $this->assertTrue($this->owner->hasRole('Asisten'));$this->assertTrue($this->owner->hasRole('Arsip'));
        $ids=$this->service->submit($this->owner,'notaris',['NOTARIS1'],false,'');$this->service->receive($this->owner,$ids,'received','Sesuai');
        $r=DB::table('archive_records')->first();$this->assertSame($this->owner->id,(int)$r->sender_id);$this->assertSame($this->owner->id,(int)$r->receiver_id);$this->assertSame('received',$r->status);$this->assertSame(2,DB::table('archive_events')->count());
    }
    public function test_privileged_roles_cannot_be_granted_by_admin_or_self(): void
    {
        $this->admin->level_user='Admin';$this->admin->save();DB::table('user_roles')->where('user_id',$this->admin->id)->delete();
        $r=Request::create('/','POST',['level_user'=>'Super Admin','roles'=>['Super Admin']]);$r->setUserResolver(fn()=>$this->admin);
        $this->expectHttp(403,fn()=>(new UserRoleService())->resolve($r,$this->owner));
        $r->setUserResolver(fn()=>$this->owner);$this->expectHttp(403,fn()=>(new UserRoleService())->resolve($r,$this->owner));
    }
    public function test_separate_sequences_continue_across_years_and_do_not_reuse_retired_numbers(): void
    {
        $this->initialized();$n=$this->records('notaris',[1]);$p=$this->records('ppat',[1]);
        $nb=$this->service->createBundle($this->archivist,'notaris','2026-12',$n,'Rak A',null,false);$pb=$this->service->createBundle($this->archivist,'ppat','2026-12',$p,'Rak B',null,false);
        $this->assertSame(599,(int)$nb->number);$this->assertSame(599,(int)$pb->number);
        $next=$this->records('notaris',[3]);$nb2=$this->service->createBundle($this->archivist,'notaris','2027-01',$next,'Rak A',null,false);$this->assertSame(600,(int)$nb2->number);
        $this->service->dissolve($this->archivist,$nb->public_id);
        $nb3=$this->service->createBundle($this->archivist,'notaris','2026-12',$n,'Rak A',null,false);$this->assertSame(601,(int)$nb3->number);$this->assertSame(600,(int)DB::table('archive_sequences')->where('kind','ppat')->value('next_number'));
    }
    public function test_same_month_kind_received_and_single_membership_are_enforced_atomically(): void
    {
        $this->initialized();$ids=$this->records('notaris',[1,2,3]);
        $this->expectHttp(422,fn()=>$this->service->createBundle($this->archivist,'notaris','2026-12',$ids,'',null,false));$this->assertSame(0,DB::table('archive_bundles')->count());
        $bundle=$this->service->createBundle($this->archivist,'notaris','2026-12',[$ids[0]],'',null,false);
        $this->expectHttp(422,fn()=>$this->service->createBundle($this->archivist,'notaris','2026-12',[$ids[0]],'',null,false));
        $ppat=$this->records('ppat',[1]);$this->expectHttp(422,fn()=>$this->service->createBundle($this->archivist,'notaris','2026-12',[$ppat[0]],'',null,false));
        $this->assertSame(1,DB::table('archive_bundles')->count());
    }
    public function test_incomplete_receipt_resubmission_and_ownership(): void
    {
        $this->expectHttp(403,fn()=>$this->service->submit($this->other,'notaris',['NOTARIS1'],false,''));
        $ids=$this->service->submit($this->owner,'notaris',['NOTARIS1'],false,'');$this->expectHttp(403,fn()=>$this->service->receive($this->owner,$ids,'received',''));
        $this->service->receive($this->archivist,$ids,'incomplete','Lampiran belum lengkap');$this->assertNull(DB::table('archive_records')->value('received_at'));
        $again=$this->service->submit($this->owner,'notaris',['NOTARIS1'],false,'Dilengkapi');$this->assertSame($ids,$again);$this->assertSame('pending',DB::table('archive_records')->value('status'));
        $this->service->cancel($this->owner,$ids[0]);$this->assertSame(0,DB::table('archive_records')->count());$this->assertSame(4,DB::table('archive_events')->count());
    }
    public function test_legacy_numbers_only_for_initial_inventory_and_counter_never_moves_back(): void
    {
        $this->initialized();$ids=$this->records('notaris',[1],true);$b=$this->service->createBundle($this->archivist,'notaris','2026-12',$ids,'',12,false);$this->assertSame(12,(int)$b->number);$this->assertSame(599,(int)DB::table('archive_sequences')->where('kind','notaris')->value('next_number'));
        $regular=$this->records('notaris',[2]);$this->expectHttp(422,fn()=>$this->service->createBundle($this->archivist,'notaris','2026-12',$regular,'',13,false));
        $this->expectHttp(422,fn()=>$this->service->setSequence($this->admin,'notaris',500));
    }
    public function test_bundle_revision_and_source_guards_and_loan_return_role(): void
    {
        $this->initialized();$ids=$this->records('notaris');$b=$this->service->createBundle($this->archivist,'notaris','2026-12',$ids,'Rak A',null,false);$this->service->finalize($this->archivist,$b->public_id);
        try{ArchiveService::guardBookEdit('notaris','NOTARIS1','2027-01-01');$this->fail('Expected period lock');}catch(ValidationException $e){$this->assertArrayHasKey('tanggal',$e->errors());}
        try{ArchiveService::guardBookDelete('notaris','NOTARIS1');$this->fail('Expected archive delete guard');}catch(ValidationException $e){$this->assertArrayHasKey('arsip',$e->errors());}
        $loan=$this->service->loan($this->owner,$ids[0],now()->addDay()->toDateString(),'Pemeriksaan');
        $this->expectHttp(422,fn()=>$this->service->loan($this->other,$ids[0],now()->addDay()->toDateString(),'Ganda'));
        $this->expectHttp(403,fn()=>$this->service->returnLoan($this->owner,$loan));$this->service->returnLoan($this->archivist,$loan);
        $this->assertSame('Dikembalikan',DB::table('peminjaman_minutas')->where('id',$loan)->value('status'));
        $this->service->updateBundle($this->archivist,$b->public_id,[$ids[0]],'Rak B',false);$row=DB::table('archive_bundles')->first();$this->assertSame(2,(int)$row->revision);$this->assertSame('draft',$row->state);
    }
    public function test_authenticated_routes_and_qr_detail_use_real_record_membership(): void
    {
        $this->getJson('/api/auth/archive/meta')->assertStatus(401);
        $this->actingAs($this->owner)->getJson('/api/auth/archive/meta')->assertOk()->assertJsonPath('data.can_manage',false);
        $this->initialized();$ids=$this->records('notaris');$b=$this->service->createBundle($this->archivist,'notaris','2026-12',$ids,'Lemari A',null,false);
        $this->actingAs($this->owner)->getJson('/api/auth/archive/bundles/'.$b->public_id)->assertOk()->assertJsonPath('data.bundle.number',599)->assertJsonCount(2,'data.records');
        $this->actingAs($this->owner)->getJson('/api/auth/archive/records?kind=notaris&period=2026-12')->assertOk()->assertJsonCount(2,'data.data');
    }
    public function test_ppat_details_and_transactional_batch_failure(): void
    {
        DB::table('data_clients')->insert(['id_client'=>'CLIENT','nama_client'=>'Client Contoh','nama_folder'=>'contoh']);
        DB::table('penghadap_ppats')->insert(['id_buku_ppat'=>'PPAT1','id_client'=>'CLIENT','status_kedudukan'=>'Diri sendiri']);
        $this->actingAs($this->owner)->getJson('/api/auth/archive/books/ppat/PPAT1')->assertOk()->assertJsonPath('data.participants.0.kedudukan','Diri sendiri')->assertJsonPath('data.book.title','Akta Contoh');
        $ids=$this->service->submit($this->owner,'notaris',['NOTARIS1','NOTARIS2'],false,'');
        $this->expectHttp(404,fn()=>$this->service->receive($this->archivist,[$ids[0],9999],'received',''));
        $this->assertSame(2,DB::table('archive_records')->where('status','pending')->count());
        $this->assertSame(0,DB::table('archive_events')->where('action','received')->count());
    }
    public function test_last_super_admin_and_legacy_role_edit_preserve_secondary_roles(): void
    {
        $service=new UserRoleService();$service->sync($this->owner,['Asisten','Arsip'],$this->admin,['Asisten']);
        $request=Request::create('/','POST',['level_user'=>'Asisten']);$request->setUserResolver(fn()=>$this->admin);
        $this->assertSame(['Asisten','Arsip'],$service->resolve($request,$this->owner));
        $request=Request::create('/','POST',['level_user'=>'Asisten','roles'=>['Asisten']]);$request->setUserResolver(fn()=>$this->admin);
        $this->expectHttp(422,fn()=>$service->resolve($request,$this->admin));
        $this->assertSame(1,DB::table('role_changes')->count());
    }
    public function test_label_endpoint_rejects_assistant_and_unfinalized_bundle(): void
    {
        $this->initialized();$ids=$this->records('notaris');$b=$this->service->createBundle($this->archivist,'notaris','2026-12',$ids,'Rak A',null,false);
        $body=['bundles'=>[$b->public_id],'type'=>'content','copies'=>1];
        $this->actingAs($this->owner)->postJson('/api/auth/archive/labels',$body)->assertForbidden();
        $this->actingAs($this->archivist)->postJson('/api/auth/archive/labels',$body)->assertStatus(422);
        $this->assertSame(0,DB::table('archive_events')->where('action','label_pdf_generated')->count());
    }
    public function test_account_save_keeps_primary_assistant_and_persists_archive_role(): void
    {
        $request=Request::create('/','POST',['id_user'=>'OWNER','email'=>'owner@example.test','level_user'=>'Asisten','roles'=>['Arsip','Asisten'],'nama_lengkap'=>'Pemilik Contoh','phone'=>'080000000000']);
        $request->setUserResolver(fn()=>$this->admin);
        $response=app(\App\Http\Controllers\UserController::class)->SaveAccount($request);
        $this->assertSame(200,$response->getStatusCode());$user=$this->owner->fresh();$this->assertSame('Asisten',$user->level_user);$this->assertSame(['Asisten','Arsip'],$user->roles);
        $request=Request::create('/','POST',['id_user'=>'OWNER','email'=>'owner@example.test','level_user'=>'Asisten','nama_lengkap'=>'Pemilik Baru','phone'=>'080000000000']);$request->setUserResolver(fn()=>$user);
        app(\App\Http\Controllers\UserController::class)->SaveAccount($request);$this->assertTrue($user->fresh()->hasRole('Arsip'));
    }
    public function test_final_label_pdf_is_generated_and_revision_is_audited(): void
    {
        Schema::create('report_settings',function(Blueprint $t){$t->id();foreach(array_keys(\App\Models\ReportSetting::defaults()) as $field)$t->text($field)->nullable();$t->timestamps();});
        $this->initialized();$ids=$this->records('notaris');$bundle=$this->service->createBundle($this->archivist,'notaris','2026-12',$ids,'Rak A',null,false);$this->service->finalize($this->archivist,$bundle->public_id);
        foreach(['content','spine','combined'] as $type){
            $response=$this->actingAs($this->archivist)->postJson('/api/auth/archive/labels',['bundles'=>[$bundle->public_id],'type'=>$type,'copies'=>2]);
            $response->assertOk()->assertHeader('Content-Type','application/pdf');$this->assertStringStartsWith('%PDF-',$response->getContent());
        }
        $printed=json_decode(DB::table('archive_bundles')->value('printed_revisions'),true);$this->assertSame(['content'=>1,'spine'=>1,'combined'=>1],$printed);$this->assertSame(3,DB::table('archive_events')->where('action','label_pdf_generated')->count());
        $this->actingAs($this->archivist)->postJson('/api/auth/archive/labels',['bundles'=>[$bundle->public_id],'type'=>'combined','copies'=>1,'height'=>80])->assertStatus(422);
    }
}
