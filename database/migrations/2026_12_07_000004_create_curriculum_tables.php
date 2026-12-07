<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curricula', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->boolean('shared')->default(false);
            $table->timestamps();
        });

        Schema::create('curriculum_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curriculum_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('curriculum_items')->cascadeOnDelete();
            $table->string('title');
            $table->string('reference')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
        });

        Schema::create('curriculum_objectives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curriculum_id')->constrained()->cascadeOnDelete();
            $table->text('objective');
        });

        Schema::create('curriculum_item_objective', function (Blueprint $table) {
            $table->foreignId('item_id')->constrained('curriculum_items')->cascadeOnDelete();
            $table->foreignId('objective_id')->constrained('curriculum_objectives')->cascadeOnDelete();
            $table->primary(['item_id', 'objective_id']);
        });

        Schema::create('curriculum_objective_exercise', function (Blueprint $table) {
            $table->foreignId('objective_id')->constrained('curriculum_objectives')->cascadeOnDelete();
            $table->string('exercise_id', 80);
            $table->foreign('exercise_id')->references('id')->on('learning_exercises')->cascadeOnDelete();
            $table->primary(['objective_id', 'exercise_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curriculum_objective_exercise');
        Schema::dropIfExists('curriculum_item_objective');
        Schema::dropIfExists('curriculum_objectives');
        Schema::dropIfExists('curriculum_items');
        Schema::dropIfExists('curricula');
    }
};
