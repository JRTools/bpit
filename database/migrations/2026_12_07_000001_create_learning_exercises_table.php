<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_exercises', function (Blueprint $table) {
            $table->string('id', 80)->primary();
            $table->string('track', 40)->nullable();
            $table->unsignedSmallInteger('position');
            $table->boolean('published')->default(false);
            $table->json('content');
            $table->timestamps();
            $table->index(['track', 'published', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_exercises');
    }
};
