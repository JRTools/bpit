<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_exercises', function (Blueprint $table) {
            $table->unsignedSmallInteger('exam_section')->nullable()->index();
        });

        foreach (['infrastructure' => 8, 'security' => 9, 'software' => 10, 'analytics' => 11, 'consulting' => 12] as $track => $section) {
            DB::table('learning_exercises')->where('track', $track)->update(['exam_section' => $section]);
        }

        DB::table('learning_exercises')->where('id', 'project-objective-v1')->whereNull('track')->update(['exam_section' => 13]);
    }

    public function down(): void
    {
        Schema::table('learning_exercises', function (Blueprint $table) {
            $table->dropIndex(['exam_section']);
            $table->dropColumn('exam_section');
        });
    }
};
