<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('curriculum_objectives', function (Blueprint $table) {
            $table->foreignId('parent_objective_id')->nullable()->constrained('curriculum_objectives')->nullOnDelete();
            $table->string('source', 100)->nullable();
            $table->string('source_reference', 160)->nullable();
            $table->string('competency_level', 160)->nullable();
            $table->unique(['curriculum_id', 'source', 'source_reference'], 'curriculum_objective_source_unique');
        });

        DB::table('curriculum_objectives')->select(['id', 'curriculum_id', 'objective'])
            ->chunkById(200, function ($objectives): void {
                foreach ($objectives as $objective) {
                    if (! preg_match('/^\[(§ \d+ Nr\. \d+(?: Buchst\. [a-z]+)?) BAProITFPrV\]/u', $objective->objective, $match)) {
                        continue;
                    }
                    $reference = [
                        'curriculum_id' => $objective->curriculum_id,
                        'source' => 'BAProITFPrV',
                        'source_reference' => $match[1],
                    ];
                    if (! DB::table('curriculum_objectives')->where($reference)->exists()) {
                        DB::table('curriculum_objectives')->where('id', $objective->id)->update([
                            'source' => $reference['source'],
                            'source_reference' => $reference['source_reference'],
                        ]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('curriculum_objectives', function (Blueprint $table) {
            $table->dropUnique('curriculum_objective_source_unique');
            $table->dropConstrainedForeignId('parent_objective_id');
            $table->dropColumn(['source', 'source_reference', 'competency_level']);
        });
    }
};
