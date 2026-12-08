<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('curriculum_objective_exercise', function (Blueprint $table) {
            $table->string('learning_role', 16)->default('practice');
            $table->unsignedSmallInteger('learning_position')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('curriculum_objective_exercise', fn (Blueprint $table) => $table->dropColumn(['learning_role', 'learning_position']));
    }
};
