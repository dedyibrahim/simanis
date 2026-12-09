<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AddEmployeeBirthdaysAndLoginCollage extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) { $table->date('birth_date')->nullable(); });
        Schema::create('login_appearance_photos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->longText('image_data');
            $table->string('image_mime', 30);
            $table->string('image_hash', 64)->index();
            $table->string('position', 10)->default('center');
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });
        $old = DB::table('login_appearances')->where('id', 1)->first();
        if ($old && $old->image_data && $old->image_hash) {
            DB::table('login_appearance_photos')->insert(['id' => (string) Str::uuid(), 'image_data' => $old->image_data, 'image_mime' => $old->image_mime, 'image_hash' => $old->image_hash, 'position' => $old->position, 'sort_order' => 0, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
    public function down()
    {
        Schema::dropIfExists('login_appearance_photos');
        Schema::table('users', function (Blueprint $table) { $table->dropColumn('birth_date'); });
    }
}