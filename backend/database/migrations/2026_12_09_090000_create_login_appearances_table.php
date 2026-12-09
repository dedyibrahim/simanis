<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class CreateLoginAppearancesTable extends Migration
{
    public function up()
    {
        Schema::create('login_appearances', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('heading', 120);
            $table->string('description', 300);
            $table->string('caption', 160);
            $table->string('position', 10)->default('center');
            $table->longText('image_data')->nullable();
            $table->string('image_mime', 30)->nullable();
            $table->string('image_hash', 64)->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }
    public function down() { Schema::dropIfExists('login_appearances'); }
}