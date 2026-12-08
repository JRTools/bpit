<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->boolean('is_trainer')->default(false));
        Schema::create('site_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('title');
            $table->string('kind', 16);
            $table->unsignedTinyInteger('visibility')->default(0);
            $table->text('body')->nullable();
            $table->boolean('published')->default(false);
            $table->string('menu_label', 120)->nullable();
            $table->unsignedSmallInteger('menu_position')->default(0);
            $table->timestamps();
        });
        Schema::create('site_page_entries', function (Blueprint $table) {
            $table->foreignId('collection_id')->constrained('site_pages')->cascadeOnDelete();
            $table->foreignId('entry_id')->constrained('site_pages')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->primary(['collection_id', 'entry_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_page_entries');
        Schema::dropIfExists('site_pages');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_trainer'));
    }
};
