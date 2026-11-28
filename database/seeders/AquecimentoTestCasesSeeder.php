<?php

namespace Database\Seeders;

use App\Models\PolygonExercise;
use App\Services\Polygon\LanguageLimitDerivationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

class AquecimentoTestCasesSeeder extends Seeder
{
    /**
     * Valida os 8 casos oficiais (.in/.out) de cada questão do Aquecimento contra
     * os exemplos do manifesto e as soluções de referência (C++17 e Python 3),
     * gravando a suíte completa em storage/app/problem_bank/{CODE}/{input,output}.
     */
    public function run(): void
    {
        $isUnitTestRuntime = app()->runningUnitTests()
            || defined('PHPUNIT_COMPOSER_INSTALL')
            || getenv('APP_ENV') === 'testing';

        if (filter_var(env('PROVA_SKIP_TESTCASE_BUILD', false), FILTER_VALIDATE_BOOLEAN)
            || ($isUnitTestRuntime && ! filter_var(env('PROVA_FORCE_TESTCASE_BUILD', false), FILTER_VALIDATE_BOOLEAN))) {
            $this->command?->warn('Pulando validação/compilação de casos de teste do Aquecimento em ambiente de testes unitários.');

            return;
        }

        $manifestPath = database_path('seeders/prova_aquecimento/manifest.json');
        if (! File::exists($manifestPath)) {
            $this->command?->error("Manifesto do Aquecimento não encontrado em: {$manifestPath}");

            return;
        }

        /** @var array<string, array<string, mixed>> $manifest */
        $manifest = json_decode(File::get($manifestPath), true) ?? [];
        $limitService = app(LanguageLimitDerivationService::class);
        $hasPython3 = Process::timeout(5)->run(['which', 'python3'])->successful();

        $this->command?->info('Validando e instalando casos de teste do Aquecimento em storage/app/problem_bank/...');

        foreach (AquecimentoProblemBankSeeder::CODES as $code) {
            $casesDir = database_path("seeders/prova_aquecimento/casos-teste/{$code}");
            $cppPath = database_path("seeders/prova_aquecimento/solutions/{$code}.cpp");
            $pyPath = database_path("seeders/prova_aquecimento/solutions/{$code}.py");

            if (! is_dir($casesDir) || ! File::exists($cppPath) || ! File::exists($pyPath)) {
                throw new \RuntimeException("Artefatos do Aquecimento ausentes para {$code}.");
            }

            $inFiles = glob("{$casesDir}/*.in") ?: [];
            natsort($inFiles);
            $inFiles = array_values($inFiles);

            if ($inFiles === []) {
                throw new \RuntimeException("Nenhum arquivo .in encontrado para {$code} em {$casesDir}.");
            }

            $hashParts = [
                File::get($cppPath),
                File::get($pyPath),
                json_encode($manifest[$code]['samples'] ?? [], JSON_UNESCAPED_UNICODE),
            ];
            foreach ($inFiles as $inFile) {
                $stem = pathinfo($inFile, PATHINFO_FILENAME);
                $outFile = "{$casesDir}/{$stem}.out";
                if (! File::exists($outFile)) {
                    throw new \RuntimeException("Arquivo .out ausente para {$code}/{$stem}.");
                }
                $hashParts[] = $stem;
                $hashParts[] = File::get($inFile);
                $hashParts[] = File::get($outFile);
            }

            $expectedHash = hash('sha256', implode("\n---\n", $hashParts));

            $bankDir = Storage::disk('local')->path("problem_bank/{$code}");
            $inputDir = "{$bankDir}/input";
            $outputDir = "{$bankDir}/output";
            $seedManifestPath = "{$bankDir}/.seed_manifest.json";

            if ($this->isUpToDate($seedManifestPath, $inputDir, $outputDir, $expectedHash)) {
                $cached = json_decode((string) File::get($seedManifestPath), true);
                $this->syncPolygonStatus($code, (int) ($cached['total_cases'] ?? 0), $limitService);

                continue;
            }

            $samples = is_array($manifest[$code]['samples'] ?? null) ? $manifest[$code]['samples'] : [];
            $totalCases = $this->validateAndInstallSuite(
                $code,
                $inFiles,
                $casesDir,
                $cppPath,
                $pyPath,
                $hasPython3,
                $samples,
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
            $this->command?->line("  [CASOS] {$code}: {$totalCases} casos validados e instalados.");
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
     * @param  array<int, string>  $inFiles
     * @param  array<int, array{input: string, output: string, is_sample?: bool}>  $samples
     */
    private function validateAndInstallSuite(
        string $code,
        array $inFiles,
        string $casesDir,
        string $cppPath,
        string $pyPath,
        bool $hasPython3,
        array $samples,
        string $inputDir,
        string $outputDir
    ): int {
        $tmpDir = Storage::disk('local')->path("temp/seed_{$code}_".uniqid());
        File::ensureDirectoryExists($tmpDir);

        try {
            $solBin = "{$tmpDir}/sol";
            $compileSol = Process::timeout(60)->run([
                'g++', '-O2', '-std=c++17', $cppPath, '-o', $solBin,
            ]);
            if (! $compileSol->successful()) {
                throw new \RuntimeException("[{$code}] Falha ao compilar {$code}.cpp: ".$compileSol->errorOutput());
            }

            File::deleteDirectory($inputDir);
            File::deleteDirectory($outputDir);
            File::ensureDirectoryExists($inputDir);
            File::ensureDirectoryExists($outputDir);

            $caseNumber = 1;

            foreach ($inFiles as $idx => $inFile) {
                $stem = pathinfo($inFile, PATHINFO_FILENAME);
                $outFile = "{$casesDir}/{$stem}.out";

                $inputText = File::get($inFile);
                if ($inputText !== '' && ! str_ends_with($inputText, "\n")) {
                    $inputText .= "\n";
                }
                $expectedOutput = File::get($outFile);
                if ($expectedOutput !== '' && ! str_ends_with($expectedOutput, "\n")) {
                    $expectedOutput .= "\n";
                }

                // Confere integridade dos 3 exemplos oficiais do manifesto contra casos 1..3
                if (isset($samples[$idx])) {
                    $sampleInput = (string) ($samples[$idx]['input'] ?? '');
                    $sampleOutput = (string) ($samples[$idx]['output'] ?? '');
                    if ($this->normalizeOutput($inputText) !== $this->normalizeOutput($sampleInput)
                        || $this->normalizeOutput($expectedOutput) !== $this->normalizeOutput($sampleOutput)) {
                        throw new \RuntimeException("[{$code}] Divergência entre exemplo ".($idx + 1)." do manifesto e caso {$stem}.");
                    }
                }

                $runCpp = Process::timeout(15)->input($inputText)->run([$solBin]);
                if (! $runCpp->successful()) {
                    throw new \RuntimeException("[{$code}] Solução C++ falhou no caso {$stem}: ".$runCpp->errorOutput());
                }
                if ($this->normalizeOutput($runCpp->output()) !== $this->normalizeOutput($expectedOutput)) {
                    throw new \RuntimeException("[{$code}] Saída C++ divergente no caso {$stem}.");
                }

                if ($hasPython3) {
                    $runPy = Process::timeout(15)->input($inputText)->run(['python3', $pyPath]);
                    if (! $runPy->successful()) {
                        throw new \RuntimeException("[{$code}] Solução Python falhou no caso {$stem}: ".$runPy->errorOutput());
                    }
                    if ($this->normalizeOutput($runPy->output()) !== $this->normalizeOutput($expectedOutput)) {
                        throw new \RuntimeException("[{$code}] Saída Python divergente no caso {$stem}.");
                    }
                }

                File::put("{$inputDir}/{$caseNumber}", $inputText);
                File::put("{$outputDir}/{$caseNumber}", $expectedOutput);
                $caseNumber++;
            }

            return $caseNumber - 1;
        } finally {
            File::deleteDirectory($tmpDir);
        }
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

        Storage::disk('local')->makeDirectory("problem_bank/{$code}/input");
        Storage::disk('local')->makeDirectory("problem_bank/{$code}/output");
    }
}
