<?php

namespace Database\Seeders;

use App\Models\PolygonExercise;
use App\Models\ProblemBank;
use App\Models\ProblemStatement;
use App\Services\Statements\LegacyStatementConverter;
use App\Services\Statements\StatementSanitizer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class AquecimentoPolygonSeeder extends Seeder
{
    /**
     * Carrega os 3 exercícios da Prova de Aquecimento em polygon_exercises
     * com soluções C++17 e Python 3, cores oficiais e diagramas.
     */
    public function run(): void
    {
        $ownerId = DB::table('users')->min('user_id');
        if ($ownerId === null) {
            $this->command?->warn('Nenhum usuário encontrado para ser dono dos rascunhos do Polygon. Rode `make prod-admin` (ou `make dev-admin`) e `make aquecimento` para criar os rascunhos no Polygon.');

            return;
        }

        $bankSeeder = new AquecimentoProblemBankSeeder;
        $manifest = $bankSeeder->loadManifest();
        if ($manifest === []) {
            $this->command?->error('Manifesto do Aquecimento não encontrado.');

            return;
        }

        $oldStatementIds = PolygonExercise::whereIn('short_name', AquecimentoProblemBankSeeder::CODES)
            ->whereNotNull('statement_id')
            ->pluck('statement_id')
            ->all();

        $this->command?->info('Carregando Prova de Aquecimento (3 exercícios) no Polygon (dono: user_id '.$ownerId.')...');

        $bankEntries = ProblemBank::whereIn('code', AquecimentoProblemBankSeeder::CODES)->get()->keyBy('code');

        foreach (AquecimentoProblemBankSeeder::CODES as $code) {
            $meta = $manifest[$code] ?? [];
            $bank = $bankEntries->get($code);

            $cppPath = database_path("seeders/prova_aquecimento/solutions/{$code}.cpp");
            $pyPath = database_path("seeders/prova_aquecimento/solutions/{$code}.py");
            $solCpp = File::exists($cppPath) ? File::get($cppPath) : '';
            $solPy = File::exists($pyPath) ? File::get($pyPath) : '';

            $title = $bank?->name ?? (string) ($meta['title'] ?? $code);

            PolygonExercise::updateOrCreate(
                ['short_name' => $code],
                [
                    'contest_id' => null,
                    'name' => $title,
                    'basename' => strtolower($code).'_'.Str::slug($title, '_'),
                    'time_limit' => $bank?->time_limit ?? (int) ($meta['time_limit'] ?? 5),
                    'memory_limit' => $bank?->memory_limit ?? (int) ($meta['memory_limit'] ?? 256),
                    'output_limit' => 1024,
                    'description' => $bank?->description ?? (string) ($meta['description'] ?? ''),
                    'input_description' => $bank?->input_description ?? (string) ($meta['input_description'] ?? ''),
                    'output_description' => $bank?->output_description ?? (string) ($meta['output_description'] ?? ''),
                    'notes' => $bank?->notes ?? (string) ($meta['notes'] ?? ''),
                    'color_name' => (string) ($meta['color_name'] ?? 'Azul'),
                    'color_hex' => (string) ($meta['color_hex'] ?? '#3B82F6'),
                    'generator_source' => '',
                    'generator_script' => '',
                    'manual_tests' => is_array($meta['samples'] ?? null) ? $meta['samples'] : [],
                    'solution_accept' => $solCpp,
                    'additional_solutions' => $solPy !== '' ? [[
                        'language' => 'python3',
                        'filename' => "{$code}.py",
                        'source' => $solPy,
                        'verdict' => 'AC',
                    ]] : [],
                    'status' => PolygonExercise::STATUS_DRAFT,
                    'published_bank_code' => $code,
                    'created_by' => (int) $ownerId,
                ]
            );
        }

        $this->syncStatements((int) $ownerId, $bankSeeder, $manifest);
        $this->cleanupOrphanedStatements($oldStatementIds);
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

    /**
     * @param  array<string, array<string, mixed>>  $manifest
     */
    private function syncStatements(int $ownerId, AquecimentoProblemBankSeeder $bankSeeder, array $manifest): void
    {
        $converter = app(LegacyStatementConverter::class);
        $sanitizer = app(StatementSanitizer::class);

        PolygonExercise::whereIn('short_name', AquecimentoProblemBankSeeder::CODES)
            ->get()
            ->each(function (PolygonExercise $exercise) use ($converter, $sanitizer, $bankSeeder, $manifest, $ownerId): void {
                $meta = $manifest[$exercise->short_name] ?? null;

                $statement = ProblemStatement::create([
                    'html' => '',
                    'css' => null,
                    'created_by' => $ownerId,
                ]);

                $asset = $bankSeeder->syncVisualAsset($statement, $exercise->short_name, $meta, $ownerId);
                $html = $bankSeeder->buildStatementHtml(
                    code: $exercise->short_name,
                    name: $exercise->name,
                    description: (string) $exercise->description,
                    inputDescription: (string) $exercise->input_description,
                    outputDescription: (string) $exercise->output_description,
                    notes: (string) $exercise->notes,
                    samples: is_array($exercise->manual_tests) ? $exercise->manual_tests : [],
                    asset: $asset,
                    meta: $meta,
                    converter: $converter,
                    sanitizer: $sanitizer,
                    includeExamples: false,
                );

                if ($html !== '') {
                    $statement->update(['html' => $html]);
                    $exercise->statement_id = $statement->id;
                    $exercise->save();
                } else {
                    $statement->delete();
                }
            });
    }
}
