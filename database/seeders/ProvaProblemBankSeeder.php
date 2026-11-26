<?php

namespace Database\Seeders;

use App\Models\ProblemBank;
use App\Models\ProblemStatement;
use App\Services\Statements\LegacyStatementConverter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ProvaProblemBankSeeder extends Seeder
{
    /**
     * @var array<int, string>
     */
    public const CODES = [
        'I01', 'I02', 'I03', 'I04', 'I05', 'I06', 'I07', 'I08', 'I09', 'I10', 'I11', 'I12',
        'T01', 'T02', 'T03', 'T04',
        'G01', 'G02', 'G03', 'G04', 'G05', 'G06',
    ];

    /**
     * Carrega as 22 questões da Prova 1 em problem_bank (idempotente, sem dependência de usuário).
     * Executado somente via `make prova-1`.
     */
    public function run(): void
    {
        $sqlPath = database_path('sql/prova_1_problem_bank.sql');

        if (! File::exists($sqlPath)) {
            $this->command?->error("Arquivo SQL não encontrado em: {$sqlPath}");

            return;
        }

        $this->command?->info('Carregando Prova 1 no Problem Bank...');
        DB::unprepared(File::get($sqlPath));

        $this->syncStatements();
    }

    public function syncStatements(): void
    {
        $converter = app(LegacyStatementConverter::class);

        ProblemBank::whereIn('code', self::CODES)
            ->with('statement')
            ->get()
            ->each(function (ProblemBank $entry) use ($converter): void {
                $html = $converter->buildStructuredHtml([
                    ['key' => 'description', 'title' => 'Descrição', 'text' => $entry->description, 'pre' => false],
                    ['key' => 'input', 'title' => 'Entrada', 'text' => $entry->input_description, 'pre' => false],
                    ['key' => 'output', 'title' => 'Saída', 'text' => $entry->output_description, 'pre' => false],
                    ['key' => 'sample_input', 'title' => 'Exemplo de Entrada', 'text' => $entry->sample_input, 'pre' => true],
                    ['key' => 'sample_output', 'title' => 'Exemplo de Saída', 'text' => $entry->sample_output, 'pre' => true],
                    ['key' => 'notes', 'title' => 'Observações', 'text' => $entry->notes, 'pre' => false],
                ]);

                if ($html === '') {
                    return;
                }

                if ($entry->statement !== null) {
                    $entry->statement->update(['html' => $html]);

                    return;
                }

                $statement = ProblemStatement::create([
                    'html' => $html,
                    'css' => null,
                    'created_by' => null,
                ]);

                $entry->statement_id = $statement->id;
                $entry->save();
            });
    }
}
