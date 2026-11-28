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

class ProvaPolygonSeeder extends Seeder
{
    /**
     * Carrega os 22 rascunhos da Fase Final em polygon_exercises.
     * Como polygon_exercises.created_by é obrigatório, usa o primeiro usuário existente como dono.
     */
    public function run(): void
    {
        $sqlPath = database_path('sql/prova_final_polygon.sql');

        if (! File::exists($sqlPath)) {
            $this->command?->error("Arquivo SQL não encontrado em: {$sqlPath}");

            return;
        }

        $ownerId = DB::table('users')->min('user_id');
        if ($ownerId === null) {
            $this->command?->warn('Nenhum usuário encontrado para ser dono dos rascunhos do Polygon. Rode `make prod-admin` (ou `make dev-admin`) e `make prova` para criar os rascunhos no Polygon.');

            return;
        }

        $oldStatementIds = PolygonExercise::whereIn('short_name', ProvaProblemBankSeeder::CODES)
            ->whereNotNull('statement_id')
            ->pluck('statement_id')
            ->all();

        $this->command?->info('Carregando Fase Final (22 exercícios) no Polygon (dono: user_id '.$ownerId.')...');

        if (DB::getDriverName() === 'mysql') {
            DB::unprepared('SET @prova_owner_id = '.(int) $ownerId.';'."\n".File::get($sqlPath));
        } else {
            $this->seedViaEloquentFallback((int) $ownerId);
        }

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
        $sanitizer = app(StatementSanitizer::class);
        $bankSeeder = new ProvaProblemBankSeeder;
        $manifest = $bankSeeder->loadManifest();

        PolygonExercise::whereIn('short_name', ProvaProblemBankSeeder::CODES)
            ->get()
            ->each(function (PolygonExercise $exercise) use ($converter, $sanitizer, $bankSeeder, $manifest, $ownerId): void {
                $meta = $manifest[$exercise->short_name] ?? null;

                $statement = ProblemStatement::create([
                    'html' => '',
                    'css' => null,
                    'created_by' => $ownerId,
                ]);

                $asset = $bankSeeder->syncVisualAsset($statement, $exercise->short_name, $meta, $ownerId);

                $html = $converter->buildStructuredHtml([
                    ['key' => 'description', 'title' => 'Descrição', 'text' => $exercise->description, 'pre' => false],
                    ['key' => 'input', 'title' => 'Entrada', 'text' => $exercise->input_description, 'pre' => false],
                    ['key' => 'output', 'title' => 'Saída', 'text' => $exercise->output_description, 'pre' => false],
                    ['key' => 'notes', 'title' => 'Limites', 'text' => $exercise->notes, 'pre' => false],
                ]);

                if ($asset !== null) {
                    $assetUrl = route('problem-assets.show', ['uuid' => $asset->uuid], false);
                    $visualKind = ($meta['visual_kind'] ?? '') === 'ilustracao' ? 'Ilustração' : 'Diagrama';
                    $alt = htmlspecialchars("{$visualKind} — {$exercise->short_name}: {$exercise->name}", ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    $caption = htmlspecialchars("{$visualKind} de apoio da questão {$exercise->short_name}", ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    $figure = "<figure class=\"statement-figure\"><img src=\"{$assetUrl}\" alt=\"{$alt}\" loading=\"lazy\"><figcaption>{$caption}</figcaption></figure>";

                    if (str_contains($html, '</section>')) {
                        $pos = strpos($html, '</section>');
                        if ($pos !== false) {
                            $html = substr($html, 0, $pos).$figure.substr($html, $pos);
                        }
                    } else {
                        $html .= "\n".$figure;
                    }
                }

                $sanitizedHtml = $sanitizer->sanitizeHtml($html);
                if ($sanitizedHtml !== '') {
                    $statement->update(['html' => $sanitizedHtml]);
                    $exercise->statement_id = $statement->id;
                    $exercise->save();
                } else {
                    $statement->delete();
                }
            });
    }

    private function seedViaEloquentFallback(int $ownerId): void
    {
        $sql = File::get(database_path('sql/prova_final_polygon.sql'));
        PolygonExercise::whereIn('short_name', ProvaProblemBankSeeder::CODES)->delete();

        $bankEntries = ProblemBank::whereIn('code', ProvaProblemBankSeeder::CODES)->get()->keyBy('code');
        $manifest = (new ProvaProblemBankSeeder)->loadManifest();

        foreach (ProvaProblemBankSeeder::CODES as $code) {
            $bank = $bankEntries->get($code);
            $genDir = database_path("seeders/prova_final/generators/{$code}");
            $genCpp = File::exists("{$genDir}/gen.cpp") ? File::get("{$genDir}/gen.cpp") : '';
            $scriptTxt = File::exists("{$genDir}/script.txt") ? File::get("{$genDir}/script.txt") : '';
            $solCpp = File::exists("{$genDir}/solution.cpp") ? File::get("{$genDir}/solution.cpp") : '';
            $samples = $manifest[$code]['samples'] ?? [];

            $title = $bank?->name ?? ($manifest[$code]['title'] ?? $code);

            PolygonExercise::create([
                'contest_id' => null,
                'name' => $title,
                'short_name' => $code,
                'basename' => strtolower($code),
                'time_limit' => $bank?->time_limit ?? 1,
                'memory_limit' => $bank?->memory_limit ?? 256,
                'output_limit' => 1024,
                'description' => $bank?->description ?? '',
                'input_description' => $bank?->input_description ?? '',
                'output_description' => $bank?->output_description ?? '',
                'notes' => $bank?->notes ?? '',
                'color_name' => 'Azul',
                'color_hex' => '#3B82F6',
                'generator_source' => $genCpp,
                'generator_script' => $scriptTxt,
                'manual_tests' => $samples,
                'solution_accept' => $solCpp,
                'status' => PolygonExercise::STATUS_DRAFT,
                'created_by' => $ownerId,
            ]);
        }

        unset($sql);
    }
}
