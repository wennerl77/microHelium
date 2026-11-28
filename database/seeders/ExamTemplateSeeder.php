<?php

namespace Database\Seeders;

use App\Models\ExamTemplate;
use App\Models\ProblemBank;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Templates fixos da Fase Final da Maratona Turing 2026 (5 horas / 300 min),
 * conforme as pastas nivel-1/2/3 e Questões.md.
 *
 * Idempotente e seguro: se o template já existir com edições manuais da UI,
 * NÃO é sobrescrito. Apenas atualiza automaticamente caso encontre exatamente
 * a assinatura legada da Prova 1 (180 min + lista antiga de questões).
 */
class ExamTemplateSeeder extends Seeder
{
    public const TEMPLATES = [
        'N1' => [
            'name' => 'Maratona Turing N1 (Iniciante) — Fase Final',
            'level' => 1,
            'problems' => ['I01', 'I02', 'I03', 'I04', 'I05', 'I06', 'I07', 'I08', 'I09', 'I10', 'I11', 'I12'],
        ],
        'N2' => [
            'name' => 'Maratona Turing N2 (Técnico) — Fase Final',
            'level' => 2,
            'problems' => ['I03', 'T01', 'I04', 'T02', 'I07', 'I09', 'T03', 'T04', 'G01', 'G04', 'G05', 'G06'],
        ],
        'N3' => [
            'name' => 'Maratona Turing N3 (Graduação) — Fase Final',
            'level' => 3,
            'problems' => ['I02', 'T01', 'I05', 'T02', 'I06', 'T04', 'G01', 'G04', 'G02', 'G05', 'G03', 'G06'],
        ],
    ];

    /**
     * Assinaturas legadas exatas da Prova 1 (para substituição automática sem apagar edições da UI).
     *
     * @var array<string, array<int, string>>
     */
    private const LEGACY_PROVA_1_PROBLEMS = [
        'N1' => ['I01', 'I02', 'I03', 'I04', 'I05', 'I06', 'I07', 'I08', 'I09', 'I10', 'I11', 'I12'],
        'N2' => ['I03', 'T01', 'T02', 'I04', 'T03', 'T04', 'I07', 'I09', 'G01', 'G04', 'G05', 'G06'],
        'N3' => ['I02', 'T01', 'T02', 'I05', 'I06', 'T04', 'G01', 'G02', 'G03', 'G04', 'G05', 'G06'],
    ];

    public function run(): void
    {
        $codes = collect(self::TEMPLATES)->pluck('problems')->flatten()->unique()->all();
        $ids = ProblemBank::whereIn('code', $codes)->pluck('id', 'code');

        $missing = array_values(array_diff($codes, $ids->keys()->all()));
        if ($missing) {
            throw new \RuntimeException('Questões ausentes no problem_bank (rode ProvaFinalSeeder antes): '.implode(', ', $missing));
        }

        DB::transaction(function () use ($ids) {
            foreach (self::TEMPLATES as $code => $def) {
                $existing = ExamTemplate::with('problems')->where('code', $code)->first();

                if ($existing !== null) {
                    $existingCodes = $existing->problems->pluck('code')->all();
                    $isLegacyProva1 = (int) $existing->duration === 180
                        && $existingCodes === (self::LEGACY_PROVA_1_PROBLEMS[$code] ?? []);

                    if (! $isLegacyProva1) {
                        continue;
                    }

                    $existing->update([
                        'name' => $def['name'],
                        'level' => $def['level'],
                        'duration' => 300,
                        'penalty' => 20,
                        'freeze_minutes' => 60,
                    ]);
                    $existing->problems()->detach();
                    foreach ($def['problems'] as $i => $problemCode) {
                        $existing->problems()->attach($ids[$problemCode], ['position' => $i + 1]);
                    }

                    continue;
                }

                $template = ExamTemplate::create([
                    'code' => $code,
                    'name' => $def['name'],
                    'level' => $def['level'],
                    'duration' => 300,
                    'penalty' => 20,
                    'freeze_minutes' => 60,
                ]);

                foreach ($def['problems'] as $i => $problemCode) {
                    $template->problems()->attach($ids[$problemCode], ['position' => $i + 1]);
                }
            }
        });

        $this->command?->info('Templates N1/N2/N3 da Fase Final (300 min) prontos.');
    }
}
