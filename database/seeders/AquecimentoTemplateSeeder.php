<?php

namespace Database\Seeders;

use App\Models\ExamTemplate;
use App\Models\ProblemBank;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Template unificado da Prova de Aquecimento da Maratona Turing 2026
 * (sem separação por nível: level = null, phase = 0), permitindo agendamento
 * nos laboratórios sem marcar times como já avaliados na Fase Final (phase = 1).
 */
class AquecimentoTemplateSeeder extends Seeder
{
    public const CODE = 'AQ';

    public const PROBLEMS = ['AQ01', 'AQ02', 'AQ03'];

    public function run(): void
    {
        $ids = ProblemBank::whereIn('code', self::PROBLEMS)->pluck('id', 'code');
        $missing = array_values(array_diff(self::PROBLEMS, $ids->keys()->all()));

        if ($missing !== []) {
            throw new \RuntimeException(
                'Questões do Aquecimento ausentes no problem_bank (rode AquecimentoProblemBankSeeder antes): '.implode(', ', $missing)
            );
        }

        DB::transaction(function () use ($ids): void {
            $existing = ExamTemplate::where('code', self::CODE)->first();
            if ($existing !== null) {
                return;
            }

            $template = ExamTemplate::create([
                'code' => self::CODE,
                'name' => 'Maratona Turing 2026 — Aquecimento (Todos os Níveis)',
                'level' => null,
                'phase' => 0,
                'duration' => 60,
                'penalty' => 20,
                'freeze_minutes' => 0,
            ]);

            foreach (self::PROBLEMS as $i => $problemCode) {
                $template->problems()->attach($ids[$problemCode], ['position' => $i + 1]);
            }
        });

        $this->command?->info('Template AQ (Aquecimento — Todos os Níveis, 60 min) pronto.');
    }
}
