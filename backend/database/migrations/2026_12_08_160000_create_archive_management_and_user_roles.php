<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class CreateArchiveManagementAndUserRoles extends Migration
{
    public function up()
    {
        Schema::create('roles',function(Blueprint $t){$t->id();$t->string('name',40)->unique();});
        Schema::create('user_roles',function(Blueprint $t){$t->unsignedBigInteger('user_id');$t->unsignedBigInteger('role_id');$t->primary(['user_id','role_id']);});
        Schema::create('role_changes',function(Blueprint $t){$t->id();$t->unsignedBigInteger('user_id');$t->unsignedBigInteger('actor_id');$t->json('before_roles');$t->json('after_roles');$t->timestamp('created_at');});
        foreach(['Super Admin','Admin','Asisten','Arsip'] as $role) DB::table('roles')->insert(['name'=>$role]);
        DB::table('users')->orderBy('id')->chunk(100,function($users){foreach($users as $u){$name=trim($u->level_user);if(!$name)continue;$name=strtoupper(str_replace(' ','',$name))==='SUPERADMIN'?'Super Admin':ucwords(strtolower($name));$role=DB::table('roles')->where('name',$name)->value('id');if(!$role)$role=DB::table('roles')->insertGetId(['name'=>$name]);DB::table('user_roles')->insert(['user_id'=>$u->id,'role_id'=>$role]);}});
        Schema::create('archive_sequences',function(Blueprint $t){$t->string('kind',12)->primary();$t->unsignedBigInteger('next_number')->default(1);$t->boolean('initialized')->default(false);$t->timestamps();});
        foreach(['notaris','ppat'] as $kind) DB::table('archive_sequences')->insert(['kind'=>$kind,'next_number'=>1,'initialized'=>false,'created_at'=>now(),'updated_at'=>now()]);
        Schema::create('archive_bundles',function(Blueprint $t){$t->id();$t->uuid('public_id')->unique();$t->string('kind',12);$t->unsignedBigInteger('number');$t->string('period',7);$t->string('location',191)->default('');$t->string('state',12)->default('draft');$t->unsignedInteger('revision')->default(1);$t->json('printed_revisions')->nullable();$t->unsignedBigInteger('created_by');$t->timestamps();$t->unique(['kind','number']);$t->index(['kind','period']);});
        Schema::create('archive_records',function(Blueprint $t){$t->id();$t->string('kind',12);$t->string('book_id',60);$t->string('status',20);$t->string('origin',12)->default('handover');$t->unsignedBigInteger('sender_id');$t->unsignedBigInteger('receiver_id')->nullable();$t->timestamp('submitted_at');$t->timestamp('received_at')->nullable();$t->text('note')->nullable();$t->unsignedBigInteger('bundle_id')->nullable()->index();$t->timestamps();$t->unique(['kind','book_id']);$t->index(['kind','status']);});
        Schema::create('archive_events',function(Blueprint $t){$t->id();$t->unsignedBigInteger('actor_id');$t->string('action',40);$t->unsignedBigInteger('record_id')->nullable()->index();$t->unsignedBigInteger('bundle_id')->nullable()->index();$t->json('data');$t->timestamp('created_at');});
        Schema::table('peminjaman_minutas',function(Blueprint $t){$t->unsignedBigInteger('archive_record_id')->nullable()->index();});
    }
    public function down()
    {
        Schema::table('peminjaman_minutas',function(Blueprint $t){$t->dropColumn('archive_record_id');});
        foreach(['archive_events','archive_records','archive_bundles','archive_sequences','role_changes','user_roles','roles'] as $name) Schema::dropIfExists($name);
    }
}
