<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('specialization', 40)->nullable();
        });

        Schema::create('learning_answers', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('exercise', 80);
            $table->text('answer');
            $table->timestamps();
            $table->primary(['user_id', 'exercise']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_answers');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('specialization');
        });
    }
};
