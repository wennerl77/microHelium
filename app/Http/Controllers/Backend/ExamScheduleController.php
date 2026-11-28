<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Contest;
use App\Models\ExamTemplate;
use App\Models\Run;
use App\Models\School;
use App\Models\SchoolTeam;
use App\Services\ExamCredentialsPdfBuilder;
use App\Services\ExamScheduler;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use League\Flysystem\FilesystemException;

class ExamScheduleController extends Controller
{
    public function index()
    {
        $contests = Contest::with('examTemplate')
            ->whereNotNull('exam_template_id')
            ->withCount(['users', 'examParticipations', 'runs'])
            ->orderByDesc('start_time')
            ->get();

        return view('backend.exams.index', compact('contests'));
    }

    public function create(Request $request, ExamScheduler $scheduler)
    {
        $templates = ExamTemplate::with('problems')
            ->orderByRaw('CASE WHEN level IS NULL THEN 1 ELSE 0 END, level ASC')
            ->get();
        $schools = School::whereNull('archived_at')->with('teams')->orderBy('name')->get();

        // Preview: quantos times do nível cada escola tem e quantos nunca fizeram prova nesta fase.
        $preview = [];
        $candidates = collect();
        $template = $templates->firstWhere('id', (int) $request->query('template_id'));
        if ($template) {
            $templatePhase = $template->effectivePhase();
            $candidates = $scheduler->candidateTeams($template, $schools->pluck('id')->all());
            foreach ($schools as $school) {
                $schoolCandidates = $candidates->where('school_id', $school->id);
                $preview[$school->id] = [
                    'total' => $schoolCandidates->count(),
                    'fresh' => $schoolCandidates->filter(
                        fn (SchoolTeam $t) => $t->participations->where('phase', $templatePhase)->isEmpty()
                    )->count(),
                ];
            }
        }

        return view('backend.exams.create', compact('templates', 'schools', 'preview', 'candidates', 'template'));
    }

    public function store(Request $request, ExamScheduler $scheduler)
    {
        $startDate = $request->input('start_date');
        $startTime = $request->input('start_time');

        if ($request->has('start_date')) {
            $combinedStart = trim((string) $startDate).' '.trim((string) $startTime);
        } else {
            $combinedStart = (string) $startTime;
        }

        $validator = Validator::make(
            array_merge($request->all(), ['combined_start' => $combinedStart]),
            [
                'template_id' => 'required|exists:exam_templates,id',
                'start_date' => $request->has('start_date') ? 'required|date_format:Y-m-d' : 'nullable',
                'start_time' => 'required',
                'combined_start' => 'required|date|after:now',
                'duration' => $request->has('duration') ? 'required|integer|min:1|max:10080' : 'nullable|integer|min:1|max:10080',
                'freeze_minutes' => $request->has('freeze_minutes') ? 'required|integer|min:0|max:10080' : 'nullable|integer|min:0|max:10080',
                'school_ids' => 'required|array|min:1',
                'school_ids.*' => 'integer|exists:schools,id',
                'team_ids' => 'required|array|min:1',
                'team_ids.*' => 'integer|exists:school_teams,id',
            ],
            [
                'template_id.required' => 'O template de prova é obrigatório.',
                'template_id.exists' => 'O template selecionado não existe.',
                'start_date.required' => 'A data de início é obrigatória.',
                'start_date.date_format' => 'A data de início deve estar no formato válido (AAAA-MM-DD).',
                'start_time.required' => 'O horário de início é obrigatório.',
                'combined_start.required' => 'A data e o horário de início são obrigatórios.',
                'combined_start.date' => 'A data e horário informados são inválidos.',
                'combined_start.after' => 'O horário de início deve ser posterior ao horário atual do servidor ('.now()->format('H:i').').',
                'duration.required' => 'A duração da prova é obrigatória.',
                'duration.integer' => 'A duração da prova deve ser um número inteiro em minutos.',
                'duration.min' => 'A duração da prova deve ser de pelo menos 1 minuto.',
                'duration.max' => 'A duração da prova não pode ultrapassar 10080 minutos (7 dias).',
                'freeze_minutes.required' => 'O tempo de congelamento é obrigatório (use 0 para desativar).',
                'freeze_minutes.integer' => 'O tempo de congelamento deve ser um número inteiro em minutos.',
                'freeze_minutes.min' => 'O tempo de congelamento não pode ser negativo.',
                'freeze_minutes.max' => 'O tempo de congelamento não pode ultrapassar 10080 minutos.',
                'school_ids.required' => 'Selecione ao menos uma escola participante.',
                'school_ids.min' => 'Selecione ao menos uma escola participante.',
                'team_ids.required' => 'Selecione ao menos um time para agendar a prova.',
                'team_ids.min' => 'Selecione ao menos um time para agendar a prova.',
                'team_ids.*.exists' => 'Um ou mais times selecionados não existem.',
            ]
        );

        $validator->after(function ($validator) use ($request): void {
            if ($validator->errors()->hasAny(['template_id', 'duration', 'freeze_minutes'])) {
                return;
            }
            if (! $request->filled('freeze_minutes')) {
                return;
            }

            $template = ExamTemplate::find($request->input('template_id'));
            if (! $template) {
                return;
            }

            $effectiveDuration = $request->filled('duration')
                ? (int) $request->input('duration')
                : (int) $template->duration;

            if ((int) $request->input('freeze_minutes') > $effectiveDuration) {
                $validator->errors()->add(
                    'freeze_minutes',
                    'O tempo de congelamento não pode ser maior que a duração da prova.'
                );
            }
        });

        if ($validator->fails()) {
            return back()->withInput()->withErrors($validator);
        }

        $data = $validator->validated();
        $template = ExamTemplate::findOrFail($data['template_id']);
        $duration = isset($data['duration']) ? (int) $data['duration'] : null;
        $freezeMinutes = isset($data['freeze_minutes']) ? (int) $data['freeze_minutes'] : null;

        try {
            $result = $scheduler->schedule(
                $template,
                Carbon::parse($combinedStart),
                $data['school_ids'],
                $request->user()->user_id,
                teamIds: $data['team_ids'],
                duration: $duration,
                freezeMinutes: $freezeMinutes,
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['team_ids' => $e->getMessage()]);
        } catch (FilesystemException $e) {
            report($e);

            return back()->withInput()->withErrors([
                'template_id' => 'Não foi possível gravar os arquivos da prova no armazenamento (verifique as permissões de storage/app). Nada foi criado.',
            ]);
        }

        // Activation links are shown once: only their hash is stored.
        return view('backend.exams.scheduled', $result);
    }

    public function show(Contest $contest)
    {
        abort_if($contest->exam_template_id === null, 404);

        $contest->load(['examTemplate', 'examParticipations.schoolTeam.school', 'examParticipations.user']);

        $runsByUser = Run::where('contest_id', $contest->id)
            ->selectRaw('user_id, COUNT(*) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        $totalRuns = (int) $runsByUser->sum();

        return view('backend.exams.show', compact('contest', 'runsByUser', 'totalRuns'));
    }

    public function cancel(Request $request, Contest $contest, ExamScheduler $scheduler)
    {
        abort_if($contest->exam_template_id === null, 404);

        $scheduler->cancel($contest, $request->user()?->user_id);

        return redirect()
            ->route('backend.exams')
            ->with('success', "Prova \"{$contest->name}\" cancelada. Os times foram liberados e as contas desativadas.");
    }

    public function removeTeam(Request $request, Contest $contest, SchoolTeam $team, ExamScheduler $scheduler)
    {
        abort_if($contest->exam_template_id === null, 404);
        abort_unless($contest->examParticipations()->where('school_team_id', $team->id)->exists(), 404);

        $scheduler->removeTeam($contest, $team, $request->user()?->user_id);

        return redirect()
            ->route('backend.exams.show', $contest)
            ->with('success', "Time \"{$team->name}\" removido da prova e conta desativada.");
    }

    public function credentialsPdf(Request $request, Contest $contest, ExamCredentialsPdfBuilder $pdfBuilder): Response
    {
        abort_if($contest->exam_template_id === null, 404);

        $rawJson = (string) $request->input('credentials_json', '');
        $decoded = $rawJson !== '' ? json_decode($rawJson, true) : $request->input('credentials', []);

        if (! is_array($decoded)) {
            abort(422, 'Credenciais inválidas para geração do PDF.');
        }

        $validated = Validator::make(
            ['credentials' => $decoded],
            [
                'credentials' => ['required', 'array', 'min:1'],
                'credentials.*.school' => ['nullable', 'string', 'max:255'],
                'credentials.*.team' => ['required', 'string', 'max:255'],
                'credentials.*.leader' => ['nullable', 'string', 'max:255'],
                'credentials.*.username' => ['required', 'string', 'max:255'],
                'credentials.*.password' => ['nullable', 'string', 'max:255'],
                'credentials.*.path' => ['nullable', 'string', 'max:255'],
                'credentials.*.members' => ['nullable', 'string', 'max:1000'],
            ]
        )->validate();

        /** @var list<array{school?: ?string, team: string, leader?: ?string, username: string, password?: ?string, path?: ?string, members?: ?string}> $rows */
        $rows = array_values($validated['credentials']);
        $binary = $pdfBuilder->build($contest, $rows);
        $slug = Str::slug($contest->name) ?: 'prova';

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"credenciais_{$slug}.pdf\"",
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
