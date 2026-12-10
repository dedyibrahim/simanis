<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class CreateBirthdayGreetingsTable extends Migration
{
    public function up(): void
    {
        Schema::create('birthday_greetings', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('user_id'); $table->unsignedSmallInteger('year');
            $table->string('status', 20); $table->timestamp('sent_at')->nullable(); $table->timestamps();
            $table->unique(['user_id', 'year']);
        });
    }
    public function down(): void { Schema::dropIfExists('birthday_greetings'); }
}
