<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Models\PolygonExercise;
use App\Models\Problem;
use App\Models\ProblemBank;
use App\Services\Polygon\LanguageLimitDerivationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ContestWizardController extends Controller
{
    /**
     * Display the contest wizard form.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $problemBank = \App\Models\ProblemBank::where('is_active', true)
            ->orderBy('difficulty')
            ->orderBy('name')
            ->get();
        return view('backend.contest-wizard', compact('problemBank'));
    }

    /**
     * Store a newly created contest from the wizard.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            // Issue #190 -- unico contra `contests`, que e onde as
            // competicoes existem. Era `unique:hackathons,eventName`, que
            // nao enxergava contest criado pela API, pelo importador ou
            // por seeder.
            'name' => 'required|string|max:255|unique:contests,name',
            'description' => 'nullable|string',
            'start_time' => 'required|date',
            'duration' => 'required|integer|min:1',
            'freeze_time' => 'required|integer|min:0',
            'penalty' => 'required|integer|min:0',
            // Issue #284 -- o mesmo teto dos outros quatro caminhos que
            // gravam a coluna (edicao, as duas rotas da API e o importador).
            // Sem ele o assistente era o unico que podia gravar um limite
            // que os outros recusariam, e a coluna agora e aplicada de fato.
            'max_file_size' => 'required|integer|min:1|max:10240',
        ]);

        $startTime = new \DateTime($validated['start_time']);
        $endTime = (clone $startTime)->modify('+' . $validated['duration'] . ' minutes');

        // Issue #190 -- so `contests`. A linha em `hackathons` nao era
        // lida por nada alem da propria tela de administracao, que agora
        // le a tabela certa.
        $contestId = DB::table('contests')->insertGetId([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'start_time' => $startTime->format('Y-m-d H:i:s'),
            'duration' => $validated['duration'],
            'freeze_time' => $validated['freeze_time'],
            'penalty' => $validated['penalty'],
            'max_file_size' => $validated['max_file_size'],
            'is_active' => (bool)$request->input('is_active', false),
            'is_public' => (bool)$request->input('is_public', false),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        self::provisionContestScaffolding($contestId, $request->input('languages', []));

        $addedCount = self::addProblemsFromBank($contestId, $request->input('problems', []));

        return redirect()->route('backend.configurations')->with('success', 'Maratona "' . $validated['name'] . '" criada com ' . $addedCount . ' problemas!');
    }

    /**
     * Site, languages and default verdicts every new contest needs. Shared
     * between the wizard and App\Services\ExamScheduler so the two paths
     * cannot drift apart.
     *
     * @param  array<int, string>  $selectedLanguages  extensions to enable
     */
    public static function provisionContestScaffolding(int $contestId, array $selectedLanguages): void
    {
        $site = \App\Models\Site::create([
            'contest_id' => $contestId,
            'name' => 'Main Site',
            'is_active' => true,
            'permit_logins' => true,
        ]);
        \App\Models\Lab::ensureDefaultsForSite($site);

        if (empty($selectedLanguages)) {
            $selectedLanguages = \App\Models\Language::DEFAULT_CONTEST_LANGUAGES;
        }

        $allLanguages = \App\Models\Language::getDefaultLanguages();
        foreach ($allLanguages as $lang) {
            $name = \App\Models\Language::FRIENDLY_NAMES[$lang['extension']] ?? $lang['name'];
            DB::table('languages')->insert([
                'contest_id' => $contestId,
                'name' => $name,
                'extension' => $lang['extension'],
                'compile_command' => $lang['compile_command'],
                'run_command' => $lang['run_command'],
                'is_active' => in_array($lang['extension'], $selectedLanguages),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // One list, in App\Models\Answer. A hand-written copy here
        // drifting from it means a contest missing a verdict row, and a
        // run that earns that verdict gets a null answer_id and looks
        // like nothing happened -- see the test in
        // tests/Feature/DefaultAnswersTest.php.
        $defaultAnswers = \App\Models\Answer::getDefaultAnswers();
        foreach ($defaultAnswers as $answer) {
            DB::table('answers')->insert(array_merge($answer, ['contest_id' => $contestId, 'created_at' => now(), 'updated_at' => now()]));
        }
    }

    /**
     * Copy the selected Problem Bank entries into a contest as real Problem
     * rows (with a starter TestCase from the bank's sample input/output).
     * Shared between the wizard (new contest) and
     * Backend\ProblemManagementController (adding to an existing contest,
     * see issue #34 -- previously there was no way to add a problem to a
     * contest after the wizard's initial creation).
     *
     * @param  bool  $preserveOrder  when true, problems (and their letters) follow the order of $problemBankIds instead of the bank's row order
     * @return int number of problems actually added
     */
    public static function addProblemsFromBank(int $contestId, array $problemBankIds, bool $preserveOrder = false): int
    {
        if (empty($problemBankIds)) {
            return 0;
        }

        return DB::transaction(function () use ($contestId, $problemBankIds, $preserveOrder) {
            // Lock this contest's existing problems for the duration of the
            // transaction: without it, two concurrent calls (two admins, or
            // a double-submit) could both read the same "next sort_order"
            // and both pass the same-basename existence check before either
            // insert commits, colliding on the (contest_id, short_name) or
            // (contest_id, basename) unique constraints.
            $existingCount = DB::table('problems')->where('contest_id', $contestId)->lockForUpdate()->count();
            $existingBasenames = DB::table('problems')->where('contest_id', $contestId)->pluck('basename');

            $problemBank = ProblemBank::with('statement')
                ->whereIn('id', $problemBankIds)
                ->where('is_active', true)
                ->get();
            if ($preserveOrder) {
                $order = array_flip(array_values($problemBankIds));
                $problemBank = $problemBank->sortBy(fn ($p) => $order[$p->id] ?? PHP_INT_MAX)->values();
            }
            $letters = range('A', 'Z');
            $colors = [['name' => 'Vermelho', 'hex' => '#EF4444'], ['name' => 'Azul', 'hex' => '#3B82F6'], ['name' => 'Verde', 'hex' => '#22C55E'], ['name' => 'Amarelo', 'hex' => '#EAB308'], ['name' => 'Roxo', 'hex' => '#A855F7'], ['name' => 'Rosa', 'hex' => '#EC4899'], ['name' => 'Laranja', 'hex' => '#F97316'], ['name' => 'Ciano', 'hex' => '#06B6D4'], ['name' => 'Indigo', 'hex' => '#6366F1'], ['name' => 'Teal', 'hex' => '#14B8A6']];

            $limitDerivationService = app(LanguageLimitDerivationService::class);
            $contestLanguages = Language::where('contest_id', $contestId)
                ->where('is_active', true)
                ->get();

            $polygonColors = PolygonExercise::whereIn('short_name', $problemBank->pluck('code')->all())
                ->get(['short_name', 'color_name', 'color_hex'])
                ->keyBy('short_name');

            $added = 0;
            $sortOrder = $existingCount;

            foreach ($problemBank as $problem) {
                $basename = Str::slug($problem->code);

                // Same problem bank entry might already have been added to
                // this contest -- keep this idempotent rather than erroring
                // on the (contest_id, short_name)/(contest_id, basename)
                // unique constraints. Skipped entries must NOT consume a
                // sort_order/letter, or a later call could reuse one still
                // held by an existing problem.
                if ($existingBasenames->contains($basename)) {
                    continue;
                }

                $clonedStatement = $problem->statement
                    ? $problem->statement->duplicate(auth()->id())
                    : null;

                $description = $clonedStatement
                    ? (filled($problem->description) ? (string) $problem->description : $clonedStatement->plainSummary())
                    : ($problem->description . "\n\n## Entrada\n" . $problem->input_description . "\n\n## Saida\n" . $problem->output_description);

                $polyColor = $polygonColors->get($problem->code);
                $defaultColor = $colors[$sortOrder % count($colors)];

                $problemId = DB::table('problems')->insertGetId([
                    'contest_id' => $contestId,
                    'statement_id' => $clonedStatement?->id,
                    'short_name' => $letters[$sortOrder] ?? chr(65 + $sortOrder),
                    'name' => $problem->name,
                    'basename' => $basename,
                    'description' => $description,
                    'time_limit' => $problem->time_limit,
                    'memory_limit' => $problem->memory_limit,
                    'color_name' => $polyColor?->color_name ?: $defaultColor['name'],
                    'color_hex' => $polyColor?->color_hex ?: $defaultColor['hex'],
                    'auto_judge' => true,
                    'is_fake' => false,
                    'sort_order' => $sortOrder,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $existingBasenames->push($basename);
                $sortOrder++;

                // If a full test case package exists for this bank problem in
                // storage/app/problem_bank/{code}/input/, copy all N test cases into
                // the contest. Otherwise fallback to the starter sample test case.
                $bankInputDir = storage_path("app/problem_bank/{$problem->code}/input");
                $bankOutputDir = storage_path("app/problem_bank/{$problem->code}/output");

                $bankFiles = is_dir($bankInputDir) ? (glob($bankInputDir . '/*') ?: []) : [];
                $bankFiles = array_filter($bankFiles, 'is_file');

                if (! empty($bankFiles)) {
                    natsort($bankFiles);
                    $bankFiles = array_values($bankFiles);

                    // Check if any file matches sample_input
                    $sampleMatched = false;
                    foreach ($bankFiles as $inFile) {
                        if (filled($problem->sample_input) && trim((string) file_get_contents($inFile)) === trim($problem->sample_input)) {
                            $sampleMatched = true;
                            break;
                        }
                    }

                    $caseNum = 1;
                    foreach ($bankFiles as $inFile) {
                        $fileBase = basename($inFile);
                        $outFile = $bankOutputDir . '/' . $fileBase;

                        $inputContent = (string) file_get_contents($inFile);
                        $outputContent = file_exists($outFile) ? (string) file_get_contents($outFile) : '';

                        $inputRelative = "problems/{$contestId}/{$basename}/input/{$caseNum}";
                        $outputRelative = "problems/{$contestId}/{$basename}/output/{$caseNum}";

                        Storage::disk('local')->put($inputRelative, $inputContent);
                        Storage::disk('local')->put($outputRelative, $outputContent);

                        $isSample = $sampleMatched
                            ? (filled($problem->sample_input) && trim($inputContent) === trim($problem->sample_input))
                            : ($caseNum === 1);

                        DB::table('test_cases')->insert([
                            'problem_id' => $problemId,
                            'number' => $caseNum,
                            'input_file' => $inputRelative,
                            'output_file' => $outputRelative,
                            'input_hash' => hash('sha256', $inputContent),
                            'output_hash' => hash('sha256', $outputContent),
                            'is_sample' => $isSample,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        $caseNum++;
                    }
                } elseif (filled($problem->sample_input) && filled($problem->sample_output)) {
                    $inputRelative = "problems/{$contestId}/{$basename}/input/1";
                    $outputRelative = "problems/{$contestId}/{$basename}/output/1";

                    Storage::disk('local')->put($inputRelative, $problem->sample_input);
                    Storage::disk('local')->put($outputRelative, $problem->sample_output);

                    DB::table('test_cases')->insert([
                        'problem_id' => $problemId,
                        'number' => 1,
                        'input_file' => $inputRelative,
                        'output_file' => $outputRelative,
                        'input_hash' => hash('sha256', $problem->sample_input),
                        'output_hash' => hash('sha256', $problem->sample_output),
                        'is_sample' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                if ($contestLanguages->isNotEmpty()) {
                    $problemModel = Problem::find($problemId);
                    if ($problemModel !== null) {
                        $derivedLimits = $limitDerivationService->deriveLimits(
                            $problemModel->time_limit ?? 1,
                            $problemModel->memory_limit ?? 256,
                            $contestLanguages
                        );
                        $limitDerivationService->applyLimitsToProblem($problemModel, $derivedLimits);
                    }
                }

                $added++;
            }

            return $added;
        });
    }
}
