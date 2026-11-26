<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Remove a trava de "uma prova por fase" em `exam_participations`, permitindo
 * que um time refaça provas (em contests distintos). A chave única
 * `(school_team_id, contest_id)` permanece para impedir duplicidade na mesma
 * prova e também sustenta a FK `school_team_id` no MySQL/PostgreSQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        $indexes = Schema::getIndexes('exam_participations');
        $hasOtherTeamIndex = collect($indexes)->contains(function (array $index): bool {
            $columns = $index['columns'] ?? [];

            return ($columns[0] ?? null) === 'school_team_id'
                && $columns !== ['school_team_id', 'phase'];
        });

        Schema::table('exam_participations', function (Blueprint $table) use ($hasOtherTeamIndex): void {
            if (! $hasOtherTeamIndex) {
                $table->index('school_team_id');
            }

            $table->dropUnique(['school_team_id', 'phase']);
        });
    }

    /**
     * ATENÇÃO: O rollback falha intencionalmente se já existirem registros
     * duplicados para o mesmo par `(school_team_id, phase)` — o que ocorre
     * assim que algum time refaz uma prova na mesma fase.
     */
    public function down(): void
    {
        $hasDuplicates = DB::table('exam_participations')
            ->select('school_team_id', 'phase')
            ->groupBy('school_team_id', 'phase')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicates) {
            throw new RuntimeException(
                'Não é possível reverter a migration: já existem times com múltiplas participações na mesma fase (school_team_id, phase).'
            );
        }

        Schema::table('exam_participations', function (Blueprint $table): void {
            $table->unique(['school_team_id', 'phase']);
        });
    }
};
