<?php

namespace Database\Seeders;

use App\Models\PolygonExercise;
use App\Models\ProblemBank;
use App\Services\Polygon\LanguageLimitDerivationService;
use Illuminate\Database\Seeder;

class ProvaAquecimentoSeeder extends Seeder
{
    /**
     * Importa exclusivamente a Prova de Aquecimento da Maratona Turing 2026
     * (AQ01..AQ03, diagramas PNG, 8 casos de teste por questão, template AQ sem
     * separação por nível e escolas/times), sem tocar na Fase Final.
     */
    public function run(): void
    {
        $this->call([
            AquecimentoProblemBankSeeder::class,
            AquecimentoPolygonSeeder::class,
            AquecimentoTemplateSeeder::class,
            SchoolSeeder::class,
            AquecimentoTestCasesSeeder::class,
        ]);

        $limitDerivationService = app(LanguageLimitDerivationService::class);
        $problems = AquecimentoProblemBankSeeder::CODES;

        $bankCount = ProblemBank::whereIn('code', $problems)->count();
        $polyCount = PolygonExercise::whereIn('short_name', $problems)->count();

        $this->command?->info('=================================================');
        $this->command?->info('AQUECIMENTO - MARATONA TURING 2026: IMPORTAÇÃO CONCLUÍDA');
        $this->command?->info('=================================================');
        $this->command?->info("Total de questões no Problem Bank: {$bankCount}/3");
        $this->command?->info("Total de exercícios no Polygon:    {$polyCount}/3");
        $this->command?->info('-------------------------------------------------');

        foreach ($problems as $code) {
            $bank = ProblemBank::where('code', $code)->first();
            $poly = PolygonExercise::where('short_name', $code)->first();
            $timeLimit = $poly?->time_limit ?? $bank?->time_limit ?? 5;
            $memoryLimit = $poly?->memory_limit ?? $bank?->memory_limit ?? 256;

            $derivedLimits = $poly
                ? $limitDerivationService->deriveForExercise($poly)
                : $limitDerivationService->deriveLimits($timeLimit, $memoryLimit);

            $limitsSummary = [];
            foreach ($derivedLimits as $dl) {
                $limitsSummary[$dl['extension']] = "{$dl['time_limit']}s / {$dl['memory_limit']}MB";
            }

            $inputDir = storage_path("app/problem_bank/{$code}/input");
            $diskCases = is_dir($inputDir) ? count(glob($inputDir.'/*') ?: []) : 0;
            $title = $bank?->name ?? $poly?->name ?? $code;

            $this->command?->line(sprintf(
                '  [OK] %-4s %-35s | Casos: %3d | C++: %ds | Python: %s | Java: %s',
                $code,
                mb_substr($title, 0, 35),
                $diskCases,
                $timeLimit,
                $limitsSummary['py'] ?? ($timeLimit * 3).'s',
                $limitsSummary['java'] ?? ($timeLimit * 2 + 1).'s'
            ));
        }

        $this->command?->info('-------------------------------------------------');
        $this->command?->info('Aquecimento pronto para agendamento em /backend/exams (Template AQ — Todos os Níveis).');
    }
}
