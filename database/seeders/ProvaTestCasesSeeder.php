<?php

namespace Database\Seeders;

use App\Models\PolygonExercise;
use App\Services\Polygon\LanguageLimitDerivationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

class ProvaTestCasesSeeder extends Seeder
{
    /**
     * Compila os geradores testlib.h e soluções oficiais C++17 da Fase Final,
     * valida os exemplos oficiais e grava todos os casos (.in/.out) em
     * storage/app/problem_bank/{CODE}/input e output.
     *
     * Usa manifesto SHA-256 por questão para tornar re-execuções instantâneas.
     */
    public function run(): void
    {
        $isUnitTestRuntime = app()->runningUnitTests()
            || defined('PHPUNIT_COMPOSER_INSTALL')
            || getenv('APP_ENV') === 'testing';

        if (filter_var(env('PROVA_SKIP_TESTCASE_BUILD', false), FILTER_VALIDATE_BOOLEAN)
            || ($isUnitTestRuntime && ! filter_var(env('PROVA_FORCE_TESTCASE_BUILD', false), FILTER_VALIDATE_BOOLEAN))) {
            $this->command?->warn('Pulando compilação de casos de teste em ambiente de testes unitários.');

            return;
        }

        $manifestPath = database_path('seeders/prova_final/manifest.json');
        if (! File::exists($manifestPath)) {
            $this->command?->error("Manifesto da Fase Final não encontrado em: {$manifestPath}");

            return;
        }

        /** @var array<string, array{title: string, visual_kind: string, asset_file: string, samples: array<int, array{input: string, output: string, is_sample: bool}>}> $manifest */
        $manifest = json_decode(File::get($manifestPath), true) ?? [];
        $includePath = base_path('resources/judge-runtime/include');
        $limitService = app(LanguageLimitDerivationService::class);

        $this->command?->info('Gerando e validando suítes completas de testes em storage/app/problem_bank/...');

        foreach (ProvaProblemBankSeeder::CODES as $code) {
            $genDir = database_path("seeders/prova_final/generators/{$code}");
            $genCppPath = "{$genDir}/gen.cpp";
            $scriptPath = "{$genDir}/script.txt";
            $solCppPath = "{$genDir}/solution.cpp";

            if (! File::exists($genCppPath) || ! File::exists($scriptPath) || ! File::exists($solCppPath)) {
                throw new \RuntimeException("Artefatos de geração ausentes para {$code} em {$genDir}");
            }

            $genCpp = File::get($genCppPath);
            $scriptTxt = File::get($scriptPath);
            $solCpp = File::get($solCppPath);
            $samples = $manifest[$code]['samples'] ?? [];

            $expectedHash = hash('sha256', implode("\n---\n", [
                $genCpp,
                $scriptTxt,
                $solCpp,
                json_encode($samples, JSON_UNESCAPED_UNICODE),
            ]));

            $bankDir = Storage::disk('local')->path("problem_bank/{$code}");
            $inputDir = "{$bankDir}/input";
            $outputDir = "{$bankDir}/output";
            $seedManifestPath = "{$bankDir}/.seed_manifest.json";

            if ($this->isUpToDate($seedManifestPath, $inputDir, $outputDir, $expectedHash)) {
                $cached = json_decode((string) File::get($seedManifestPath), true);
                $this->syncPolygonStatus($code, (int) ($cached['total_cases'] ?? 0), $limitService);

                continue;
            }

            $totalCases = $this->buildProblemSuite(
                $code,
                $genCppPath,
                $solCppPath,
                $scriptTxt,
                $samples,
                $includePath,
                $inputDir,
                $outputDir
            );

            File::put($seedManifestPath, json_encode([
                'code' => $code,
                'hash' => $expectedHash,
                'total_cases' => $totalCases,
                'generated_at' => now()->toIso8601String(),
            ], JSON_PRETTY_PRINT));

            $this->syncPolygonStatus($code, $totalCases, $limitService);
            $this->command?->line("  [CASOS] {$code}: {$totalCases} casos gerados e triados.");
        }
    }

    private function isUpToDate(string $seedManifestPath, string $inputDir, string $outputDir, string $expectedHash): bool
    {
        if (! File::exists($seedManifestPath) || ! is_dir($inputDir) || ! is_dir($outputDir)) {
            return false;
        }

        $data = json_decode((string) File::get($seedManifestPath), true);
        if (! is_array($data) || ($data['hash'] ?? '') !== $expectedHash) {
            return false;
        }

        $total = (int) ($data['total_cases'] ?? 0);
        if ($total < 1) {
            return false;
        }

        return File::exists("{$inputDir}/1")
            && File::exists("{$outputDir}/1")
            && File::exists("{$inputDir}/{$total}")
            && File::exists("{$outputDir}/{$total}");
    }

    /**
     * @param  array<int, array{input: string, output: string, is_sample?: bool}>  $samples
     */
    private function buildProblemSuite(
        string $code,
        string $genCppPath,
        string $solCppPath,
        string $scriptTxt,
        array $samples,
        string $includePath,
        string $inputDir,
        string $outputDir
    ): int {
        $tmpDir = Storage::disk('local')->path("temp/seed_{$code}_".uniqid());
        File::ensureDirectoryExists($tmpDir);

        try {
            $genBin = "{$tmpDir}/gen";
            $solBin = "{$tmpDir}/sol";

            $compileGen = Process::timeout(60)->run([
                'g++', '-O2', '-std=c++20', '-I', $includePath, $genCppPath, '-o', $genBin,
            ]);
            if (! $compileGen->successful()) {
                throw new \RuntimeException("[{$code}] Falha ao compilar gen.cpp: ".$compileGen->errorOutput());
            }

            $compileSol = Process::timeout(60)->run([
                'g++', '-O2', '-std=c++17', $solCppPath, '-o', $solBin,
            ]);
            if (! $compileSol->successful()) {
                throw new \RuntimeException("[{$code}] Falha ao compilar solution.cpp: ".$compileSol->errorOutput());
            }

            File::deleteDirectory($inputDir);
            File::deleteDirectory($outputDir);
            File::ensureDirectoryExists($inputDir);
            File::ensureDirectoryExists($outputDir);

            $caseNumber = 1;

            // 1. Exemplos oficiais (1..3)
            foreach ($samples as $sample) {
                $inputText = (string) ($sample['input'] ?? '');
                if ($inputText !== '' && ! str_ends_with($inputText, "\n")) {
                    $inputText .= "\n";
                }

                $runSol = Process::timeout(15)->input($inputText)->run([$solBin]);
                if (! $runSol->successful()) {
                    throw new \RuntimeException("[{$code}] Solução falhou no exemplo {$caseNumber}: ".$runSol->errorOutput());
                }

                $actualOutput = $runSol->output();
                $expectedOutput = (string) ($sample['output'] ?? '');
                if ($this->normalizeOutput($actualOutput) !== $this->normalizeOutput($expectedOutput)) {
                    throw new \RuntimeException("[{$code}] Saída divergente no exemplo {$caseNumber}.");
                }

                File::put("{$inputDir}/{$caseNumber}", $inputText);
                File::put("{$outputDir}/{$caseNumber}", $actualOutput);
                $caseNumber++;
            }

            // 2. Casos do script.txt (4..N)
            $scriptArgs = $this->parseScript($scriptTxt);
            foreach ($scriptArgs as $args) {
                $runGen = Process::timeout(15)->run(array_merge([$genBin], $args));
                if (! $runGen->successful() || trim($runGen->output()) === '') {
                    throw new \RuntimeException("[{$code}] Gerador falhou no caso {$caseNumber}: ".$runGen->errorOutput());
                }

                $inputText = $runGen->output();
                $runSol = Process::timeout(15)->input($inputText)->run([$solBin]);
                if (! $runSol->successful() || trim($runSol->output()) === '') {
                    throw new \RuntimeException("[{$code}] Solução falhou no caso {$caseNumber}: ".$runSol->errorOutput());
                }

                File::put("{$inputDir}/{$caseNumber}", $inputText);
                File::put("{$outputDir}/{$caseNumber}", $runSol->output());
                $caseNumber++;
            }

            return $caseNumber - 1;
        } finally {
            File::deleteDirectory($tmpDir);
        }
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function parseScript(string $script): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $script) ?: [];
        $parsed = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || str_starts_with($trimmed, '//')) {
                continue;
            }

            $cleaned = preg_replace('/>\s*\$?.*$/', '', $trimmed);
            $cleaned = preg_replace('/^(\.\/)?gen(\.exe)?\b\s*/i', '', trim((string) $cleaned));
            $cleaned = trim((string) $cleaned);

            if ($cleaned === '') {
                $parsed[] = [];

                continue;
            }

            preg_match_all('/"([^"]*)"|\'([^\']*)\'|(\S+)/', $cleaned, $matches, PREG_SET_ORDER);
            $args = [];
            foreach ($matches as $m) {
                if (($m[1] ?? '') !== '') {
                    $args[] = $m[1];
                } elseif (($m[2] ?? '') !== '') {
                    $args[] = $m[2];
                } elseif (($m[3] ?? '') !== '') {
                    $args[] = $m[3];
                }
            }
            $parsed[] = $args;
        }

        return $parsed;
    }

    private function normalizeOutput(string $text): string
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($text)) ?: [];

        return implode("\n", array_map(
            static fn (string $line): string => preg_replace('/\s+/', ' ', trim($line)) ?? trim($line),
            $lines
        ));
    }

    private function syncPolygonStatus(string $code, int $totalCases, LanguageLimitDerivationService $limitService): void
    {
        $poly = PolygonExercise::where('short_name', $code)->first();
        if (! $poly) {
            return;
        }

        $derivedLimits = $limitService->deriveForExercise($poly, LanguageLimitDerivationService::SOURCE_MEASURED);

        $poly->status = PolygonExercise::STATUS_PUBLISHED;
        $poly->published_bank_code = $code;
        $poly->calibration_results = [
            'status' => PolygonExercise::STATUS_CALIBRATED,
            'summary' => [
                'total_tests' => $totalCases,
                'accept_passed' => true,
                'max_time_seconds' => 0.0,
                'max_memory_mb' => 0.0,
                'tle_calibrated' => null,
                'wrong_calibrated' => null,
                'warnings' => [],
            ],
            'cases' => [],
            'language_limits' => $derivedLimits,
        ];
        $poly->save();

        // Garante visibilidade do diretório local caso Storage::disk('local') seja inspecionado
        Storage::disk('local')->makeDirectory("problem_bank/{$code}/input");
        Storage::disk('local')->makeDirectory("problem_bank/{$code}/output");
    }
}
