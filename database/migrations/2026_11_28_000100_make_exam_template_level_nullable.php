<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Permite templates de prova sem separação por nível (ex.: Aquecimento, level = NULL)
 * e define a fase padrão do template (`phase = 0` para Aquecimento, `1` para Fase Final),
 * garantindo que participações no aquecimento não marquem times como já avaliados na Fase Final.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_templates', function (Blueprint $table): void {
            $table->unsignedTinyInteger('level')->nullable()->change();
            $table->unsignedTinyInteger('phase')->default(1)->after('level');
        });
    }

    public function down(): void
    {
        $hasNullLevels = DB::table('exam_templates')->whereNull('level')->exists();
        if ($hasNullLevels) {
            throw new RuntimeException(
                'Não é possível reverter a migration: existem templates sem nível (level IS NULL).'
            );
        }

        Schema::table('exam_templates', function (Blueprint $table): void {
            $table->dropColumn('phase');
            $table->unsignedTinyInteger('level')->nullable(false)->change();
        });
    }
};
