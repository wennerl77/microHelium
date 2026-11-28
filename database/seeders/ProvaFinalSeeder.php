<?php

namespace Database\Seeders;

use App\Models\PolygonExercise;
use App\Models\ProblemBank;
use App\Services\Polygon\LanguageLimitDerivationService;
use Illuminate\Database\Seeder;

class ProvaFinalSeeder extends Seeder
{
    /**
     * Seeds Fase Final (Maratona Turing 2026) problems into problem_bank and polygon_exercises,
     * registers visual PNG assets, builds and validates the full test case suites on disk,
     * creates/updates N1/N2/N3 templates (300 min), and imports schools/teams.
     */
    public function run(): void
    {
        $this->call([
            ProvaProblemBankSeeder::class,
            ProvaPolygonSeeder::class,
            ExamTemplateSeeder::class,
            SchoolSeeder::class,
            ProvaTestCasesSeeder::class,
        ]);

        $limitDerivationService = app(LanguageLimitDerivationService::class);
        $problems = ProvaProblemBankSeeder::CODES;

        $bankCount = ProblemBank::whereIn('code', $problems)->count();
        $polyCount = PolygonExercise::whereIn('short_name', $problems)->count();

        $this->command?->info('=================================================');
        $this->command?->info('FASE FINAL - MARATONA TURING 2026: IMPORTAÇÃO CONCLUÍDA');
        $this->command?->info('=================================================');
        $this->command?->info("Total de questões no Problem Bank: {$bankCount}/22");
        $this->command?->info("Total de exercícios no Polygon:    {$polyCount}/22");
        $this->command?->info('-------------------------------------------------');

        foreach ($problems as $code) {
            $bank = ProblemBank::where('code', $code)->first();
            $poly = PolygonExercise::where('short_name', $code)->first();
            $timeLimit = $poly?->time_limit ?? $bank?->time_limit ?? 1;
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
        $this->command?->info('Fase Final pronta para agendamento em /backend/exams (N1/N2/N3 - 300 min).');
    }
}
