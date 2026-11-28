<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Contest;
use App\Models\PolygonExercise;
use App\Models\ProblemStatement;
use App\Services\Polygon\LanguageLimitDerivationService;
use App\Services\Polygon\PolygonCalibrationService;
use App\Services\Polygon\PolygonGeneratorService;
use App\Services\Polygon\PolygonPublishService;
use App\Services\Statements\StatementSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PolygonExerciseController extends Controller
{
    public function __construct(
        protected PolygonGeneratorService $generatorService,
        protected PolygonCalibrationService $calibrationService,
        protected PolygonPublishService $publishService,
        protected LanguageLimitDerivationService $limitDerivationService,
        protected StatementSanitizer $statementSanitizer
    ) {}

    /**
     * Lists all polygon exercise drafts with associated contest, filters, counts, and available contests.
     */
    public function index(Request $request): JsonResponse
    {
        $query = PolygonExercise::with('contest');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->has('contest_id')) {
            $contestId = $request->query('contest_id');
            if ($contestId === 'none' || $contestId === 'null' || $contestId === '0') {
                $query->whereNull('contest_id');
            } elseif (is_numeric($contestId) && (int) $contestId > 0) {
                $query->where('contest_id', (int) $contestId);
            }
        }

        if ($request->filled('search')) {
            $search = '%' . $request->query('search') . '%';
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', $search)
                  ->orWhere('short_name', 'like', $search)
                  ->orWhere('basename', 'like', $search);
            });
        }

        $exercises = $query->latest()->get();
        $drafts = $exercises->where('status', '!==', 'published')->values();
        $published = $exercises->where('status', '===', 'published')->values();
        $contests = Contest::select('id', 'name')->orderBy('name')->get();

        $counts = [
            'total' => PolygonExercise::count(),
            'draft' => PolygonExercise::where('status', 'draft')->count(),
            'generated' => PolygonExercise::where('status', 'generated')->count(),
            'calibrated' => PolygonExercise::where('status', 'calibrated')->count(),
            'published' => PolygonExercise::where('status', 'published')->count(),
        ];

        return response()->json([
            'data' => $exercises,
            'exercises' => $exercises,
            'drafts' => $drafts,
            'published' => $published,
            'counts' => $counts,
            'contests' => $contests,
        ], 200);
    }

    /**
     * Creates a new polygon exercise draft.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:200',
            'short_name' => 'required|string|max:10',
            'basename' => 'required|string|max:100',
            'time_limit' => 'nullable|integer|min:1',
            'memory_limit' => 'nullable|integer|min:16',
            'output_limit' => 'nullable|integer|min:1',
            'contest_id' => 'nullable|exists:contests,id',
            'description' => 'nullable|string',
            'input_description' => 'nullable|string',
            'output_description' => 'nullable|string',
            'notes' => 'nullable|string',
            'color_name' => 'nullable|string|max:50',
            'color_hex' => 'nullable|string|max:7',
            'generator_source' => 'nullable|string',
            'generator_script' => 'nullable|string',
            'manual_tests' => 'nullable',
            'solution_accept' => 'nullable|string',
            'solution_tle' => 'nullable|string',
            'solution_wrong' => 'nullable|string',
            'additional_solutions' => 'nullable',
            'html' => 'nullable|string',
            'css' => 'nullable|string',
            'statement_html' => 'nullable|string',
            'statement_css' => 'nullable|string',
        ]);

        $exerciseData = Arr::except($validated, ['html', 'css', 'statement_html', 'statement_css']);
        $exerciseData['time_limit'] = $exerciseData['time_limit'] ?? 1;
        $exerciseData['memory_limit'] = $exerciseData['memory_limit'] ?? 256;
        $exerciseData['output_limit'] = $exerciseData['output_limit'] ?? 1024;
        $exerciseData['status'] = PolygonExercise::STATUS_DRAFT;
        $exerciseData['created_by'] = Auth::id() ?? 1;

        $exercise = PolygonExercise::create($exerciseData);
        $this->syncStatement($exercise, $request, createIfMissing: true);
        $exercise->load('statement');

        $data = $this->serializeExercise($exercise);

        return response()->json([
            'data' => $data,
            'exercise' => $exercise,
            ...$data,
        ], 201);
    }

    /**
     * Reads a safe preview of a test case file without exhausting memory.
     *
     * @return array{content: ?string, size: int, is_truncated: bool, preview: string}
     */
    public static function readPreview(string $path, int $maxBytes = 2048): array
    {
        if (! file_exists($path)) {
            return ['content' => null, 'size' => 0, 'is_truncated' => false, 'preview' => ''];
        }

        $size = (int) @filesize($path);
        if ($size === 0) {
            return ['content' => '', 'size' => 0, 'is_truncated' => false, 'preview' => ''];
        }

        $fp = @fopen($path, 'r');
        if (! $fp) {
            return ['content' => '', 'size' => $size, 'is_truncated' => false, 'preview' => ''];
        }

        $bytesToRead = min($size, $maxBytes);
        $chunk = fread($fp, $bytesToRead) ?: '';
        fclose($fp);

        $isTruncated = $size > $maxBytes;
        $content = $isTruncated ? $chunk . "\n... [truncado, tamanho total: " . number_format($size) . " bytes]" : $chunk;
        $preview = mb_substr($chunk, 0, 256);

        return [
            'content' => $content,
            'size' => $size,
            'is_truncated' => $isTruncated,
            'preview' => $preview,
        ];
    }

    /**
     * Shows a polygon exercise draft with its generated test cases and available contests.
     */
    public function show(string|int $id): JsonResponse
    {
        $exercise = PolygonExercise::with(['contest', 'statement'])->findOrFail($id);
        $testsDir = $exercise->getTempDirectory() . '/tests';

        $cases = [];
        if (is_dir($testsDir)) {
            $inFiles = glob($testsDir . '/*.in') ?: [];
            natsort($inFiles);
            foreach (array_values($inFiles) as $idx => $inFile) {
                $number = $idx + 1;
                $outFile = preg_replace('/\.in$/', '.out', $inFile);
                $hasOut = file_exists($outFile);

                $inData = self::readPreview($inFile, 2048);
                $outData = $hasOut ? self::readPreview($outFile, 2048) : null;

                $isSample = false;
                if (!empty($exercise->manual_tests) && is_array($exercise->manual_tests)) {
                    if (isset($exercise->manual_tests[$idx]['is_sample'])) {
                        $isSample = (bool) $exercise->manual_tests[$idx]['is_sample'];
                    }
                }
                if (!empty($exercise->calibration_results['cases']) && is_array($exercise->calibration_results['cases'])) {
                    foreach ($exercise->calibration_results['cases'] as $c) {
                        if (($c['number'] ?? null) == $number && !empty($c['is_sample'])) {
                            $isSample = true;
                            break;
                        }
                    }
                }

                $cases[] = [
                    'number' => $number,
                    'input_file' => $inFile,
                    'output_file' => $hasOut ? $outFile : null,
                    'size_bytes' => $inData['size'],
                    'input_bytes' => $inData['size'],
                    'output_bytes' => $outData['size'] ?? 0,
                    'is_sample' => $isSample,
                    'is_truncated' => $inData['is_truncated'] || ($outData['is_truncated'] ?? false),
                    'input' => $inData['content'] ?? '',
                    'output' => $outData['content'] ?? null,
                    'preview' => $inData['preview'],
                ];
            }
        }

        $contests = Contest::select('id', 'name')->orderBy('name')->get();

        $data = $this->serializeExercise($exercise);
        $data['cases'] = $cases;

        return response()->json([
            'data' => $data,
            'exercise' => $exercise,
            'cases' => $cases,
            'contests' => $contests,
            ...$data,
        ], 200);
    }

    /**
     * Downloads an individual test case file (.in or .out) via direct streaming.
     */
    public function downloadTestCase(Request $request, string|int $id, int $caseNumber): BinaryFileResponse
    {
        $exercise = PolygonExercise::findOrFail($id);
        $testsDir = $exercise->getTempDirectory() . '/tests';

        $type = $request->query('type', 'in') === 'out' ? 'out' : 'in';
        $candidates = [
            $testsDir . '/' . sprintf('%03d.%s', $caseNumber, $type),
            $testsDir . '/' . sprintf('%d.%s', $caseNumber, $type),
        ];

        $filePath = null;
        foreach ($candidates as $candidate) {
            if (file_exists($candidate)) {
                $filePath = $candidate;
                break;
            }
        }

        if (! $filePath) {
            $inFiles = glob($testsDir . '/*.in') ?: [];
            natsort($inFiles);
            $inFiles = array_values($inFiles);
            $idx = $caseNumber - 1;
            if (isset($inFiles[$idx])) {
                $candidate = $type === 'out' ? preg_replace('/\.in$/', '.out', $inFiles[$idx]) : $inFiles[$idx];
                if (file_exists($candidate)) {
                    $filePath = $candidate;
                }
            }
        }

        if (! $filePath || ! file_exists($filePath)) {
            abort(404, "Arquivo de teste caso #{$caseNumber} ({$type}) não encontrado.");
        }

        $baseDownloadName = sprintf('%s_%03d.%s', $exercise->basename, $caseNumber, $type);

        return response()->download($filePath, $baseDownloadName, [
            'Content-Type' => 'text/plain',
        ]);
    }

    /**
     * Updates a polygon exercise draft and manages state transitions.
     */
    public function update(Request $request, string|int $id): JsonResponse
    {
        $exercise = PolygonExercise::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:200',
            'short_name' => 'sometimes|required|string|max:10',
            'basename' => 'sometimes|required|string|max:100',
            'time_limit' => 'nullable|integer|min:1',
            'memory_limit' => 'nullable|integer|min:16',
            'output_limit' => 'nullable|integer|min:1',
            'contest_id' => 'nullable|exists:contests,id',
            'description' => 'nullable|string',
            'input_description' => 'nullable|string',
            'output_description' => 'nullable|string',
            'notes' => 'nullable|string',
            'color_name' => 'nullable|string|max:50',
            'color_hex' => 'nullable|string|max:7',
            'generator_source' => 'nullable|string',
            'generator_script' => 'nullable|string',
            'manual_tests' => 'nullable',
            'solution_accept' => 'nullable|string',
            'solution_tle' => 'nullable|string',
            'solution_wrong' => 'nullable|string',
            'additional_solutions' => 'nullable',
            'html' => 'nullable|string',
            'css' => 'nullable|string',
            'statement_html' => 'nullable|string',
            'statement_css' => 'nullable|string',
        ]);

        // State machine rule: if calibrated and generator or structural limits changed, revert to draft
        if ($exercise->status === PolygonExercise::STATUS_CALIBRATED) {
            $generatorChanged = ($request->has('generator_source') && $request->input('generator_source') !== $exercise->generator_source)
                || ($request->has('generator_script') && $request->input('generator_script') !== $exercise->generator_script)
                || ($request->has('manual_tests') && $request->input('manual_tests') != $exercise->manual_tests);

            $limitsChanged = ($request->has('time_limit') && (int) $request->input('time_limit') !== (int) $exercise->time_limit)
                || ($request->has('memory_limit') && (int) $request->input('memory_limit') !== (int) $exercise->memory_limit);

            if ($generatorChanged || $limitsChanged) {
                $exercise->status = PolygonExercise::STATUS_DRAFT;
            }
        }

        $exercise->fill(Arr::except($validated, ['html', 'css', 'statement_html', 'statement_css']));
        $exercise->save();

        $this->syncStatement($exercise, $request, createIfMissing: ! $exercise->statement_id);
        $exercise->load('statement');

        $data = $this->serializeExercise($exercise);

        return response()->json([
            'data' => $data,
            'exercise' => $exercise,
            'message' => 'Rascunho atualizado com sucesso.',
            ...$data,
        ], 200);
    }

    /**
     * Sincroniza e sanitiza o HTML e CSS do enunciado no ProblemStatement vinculado.
     */
    private function syncStatement(PolygonExercise $exercise, Request $request, bool $createIfMissing = false): void
    {
        $hasHtml = $request->has('html') || $request->has('statement_html');
        $hasCss = $request->has('css') || $request->has('statement_css');

        if (! $hasHtml && ! $hasCss && ! $createIfMissing) {
            return;
        }

        $statement = $exercise->statement;

        $rawHtml = $hasHtml
            ? (string) ($request->input('html') ?? $request->input('statement_html') ?? '')
            : (string) ($statement?->html ?? '');

        $rawCss = $hasCss
            ? (string) ($request->input('css') ?? $request->input('statement_css') ?? '')
            : (string) ($statement?->css ?? '');

        $sanitized = $this->statementSanitizer->sanitize($rawHtml, $rawCss);

        if ($statement) {
            $statement->update([
                'html' => $sanitized['html'],
                'css' => $sanitized['css'],
            ]);

            return;
        }

        $statement = ProblemStatement::create([
            'html' => $sanitized['html'],
            'css' => $sanitized['css'],
            'created_by' => $exercise->created_by ?? Auth::id() ?? 1,
        ]);

        $exercise->statement_id = $statement->id;
        $exercise->save();
    }

    /**
     * Serializa o exercício incluindo os campos de enunciado HTML/CSS sanitizados.
     *
     * @return array<string, mixed>
     */
    private function serializeExercise(PolygonExercise $exercise): array
    {
        $data = $exercise->toArray();
        $data['statement_html'] = $exercise->statement?->html ?? '';
        $data['statement_css'] = $exercise->statement?->css ?? '';

        return $data;
    }

    /**
     * Deletes a polygon exercise draft and purges its workspace directory.
     */
    public function destroy(string|int $id): Response
    {
        $exercise = PolygonExercise::findOrFail($id);
        $this->generatorService->cleanTempDirectory($exercise);
        $exercise->delete();

        return response()->noContent();
    }

    /**
     * Compiles the exercise generator source code (gen.cpp).
     */
    public function compileGenerator(Request $request, string|int $id): JsonResponse
    {
        $exercise = PolygonExercise::findOrFail($id);
        $result = $this->generatorService->compileGenerator($exercise);

        return response()->json([
            'success' => (bool) ($result['success'] ?? false),
            'output' => (string) ($result['output'] ?? ''),
            ...$result,
        ], 200);
    }

    /**
     * Executes the test generator script and produces .in files.
     */
    public function generateTests(Request $request, string|int $id): JsonResponse
    {
        $exercise = PolygonExercise::findOrFail($id);
        $result = $this->generatorService->generateTests($exercise);

        return response()->json([
            'success' => (bool) ($result['success'] ?? false),
            'total_tests' => (int) ($result['total_tests'] ?? 0),
            'cases' => $result['cases'] ?? [],
            ...$result,
        ], 200);
    }

    /**
     * Runs calibration on all test cases with ACCEPT, TLE, and WRONG solutions.
     */
    public function calibrate(Request $request, string|int $id): JsonResponse
    {
        $exercise = PolygonExercise::findOrFail($id);

        try {
            $result = $this->calibrationService->calibrate($exercise);

            return response()->json([
                'data' => $result,
                ...$result,
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'failed',
                'message' => 'Erro ao calibrar soluções: ' . $e->getMessage(),
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Publishes a calibrated polygon exercise into a contest or global problem bank.
     */
    public function publish(Request $request, string|int $id): JsonResponse
    {
        $exercise = PolygonExercise::findOrFail($id);

        try {
            $forceTarget = $request->input('target');
            $result = $this->publishService->publish($exercise, $forceTarget);

            return response()->json([
                'success' => true,
                'target' => $result['target'],
                'problem_id' => $result['problem_id'] ?? null,
                'bank_code' => $result['bank_code'] ?? null,
                'data' => $result,
                ...$result,
            ], 200);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
