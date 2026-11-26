<?php

namespace Database\Seeders;

use App\Models\PolygonExercise;
use App\Models\ProblemStatement;
use App\Services\Statements\LegacyStatementConverter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ProvaPolygonSeeder extends Seeder
{
    /**
     * Carrega os 22 rascunhos da Prova 1 em polygon_exercises.
     * Como polygon_exercises.created_by é obrigatório, usa o primeiro usuário existente como dono.
     * Executado somente via `make prova-1`.
     */
    public function run(): void
    {
        $sqlPath = database_path('sql/prova_1_polygon.sql');

        if (! File::exists($sqlPath)) {
            $this->command?->error("Arquivo SQL não encontrado em: {$sqlPath}");

            return;
        }

        $ownerId = DB::table('users')->min('user_id');
        if ($ownerId === null) {
            $this->command?->error('Nenhum usuário encontrado para ser dono dos rascunhos do Polygon. Rode `make seed-admin` e depois `make prova-1`.');

            return;
        }

        $oldStatementIds = PolygonExercise::whereIn('short_name', ProvaProblemBankSeeder::CODES)
            ->whereNotNull('statement_id')
            ->pluck('statement_id')
            ->all();

        $this->command?->info('Carregando Prova 1 no Polygon (dono: user_id '.$ownerId.')...');
        DB::unprepared('SET @prova_owner_id = '.(int) $ownerId.';'."\n".File::get($sqlPath));

        $this->cleanupOrphanedStatements($oldStatementIds);
        $this->syncStatements((int) $ownerId);
    }

    /**
     * @param  array<int, int|string>  $candidateIds
     */
    public function cleanupOrphanedStatements(array $candidateIds): void
    {
        if ($candidateIds === []) {
            return;
        }

        $referencedIds = array_unique(array_merge(
            DB::table('polygon_exercises')->whereIn('statement_id', $candidateIds)->pluck('statement_id')->all(),
            DB::table('problem_bank')->whereIn('statement_id', $candidateIds)->pluck('statement_id')->all(),
            DB::table('problems')->whereIn('statement_id', $candidateIds)->pluck('statement_id')->all(),
        ));

        $orphanedIds = array_values(array_diff($candidateIds, $referencedIds));
        if ($orphanedIds !== []) {
            ProblemStatement::whereIn('id', $orphanedIds)->delete();
        }
    }

    public function syncStatements(int $ownerId): void
    {
        $converter = app(LegacyStatementConverter::class);

        PolygonExercise::whereIn('short_name', ProvaProblemBankSeeder::CODES)
            ->get()
            ->each(function (PolygonExercise $exercise) use ($converter, $ownerId): void {
                $html = $converter->buildStructuredHtml([
                    ['key' => 'description', 'title' => 'Descrição', 'text' => $exercise->description, 'pre' => false],
                    ['key' => 'input', 'title' => 'Entrada', 'text' => $exercise->input_description, 'pre' => false],
                    ['key' => 'output', 'title' => 'Saída', 'text' => $exercise->output_description, 'pre' => false],
                    ['key' => 'notes', 'title' => 'Observações', 'text' => $exercise->notes, 'pre' => false],
                ]);

                if ($html === '') {
                    return;
                }

                $statement = ProblemStatement::create([
                    'html' => $html,
                    'css' => null,
                    'created_by' => $ownerId,
                ]);

                $exercise->statement_id = $statement->id;
                $exercise->save();
            });
    }
}
