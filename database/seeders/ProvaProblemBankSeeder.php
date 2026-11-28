<?php

namespace Database\Seeders;

use App\Models\ProblemAsset;
use App\Models\ProblemBank;
use App\Models\ProblemStatement;
use App\Services\Statements\LegacyStatementConverter;
use App\Services\Statements\StatementSanitizer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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
     * Carrega as 22 questões da Fase Final em problem_bank (idempotente, sem dependência de usuário).
     */
    public function run(): void
    {
        $sqlPath = database_path('sql/prova_final_problem_bank.sql');

        if (! File::exists($sqlPath)) {
            $this->command?->error("Arquivo SQL não encontrado em: {$sqlPath}");

            return;
        }

        $this->command?->info('Carregando Fase Final (22 questões) no Problem Bank...');

        if (DB::getDriverName() === 'mysql') {
            DB::unprepared(File::get($sqlPath));
        } else {
            $this->seedViaEloquentFallback($sqlPath);
        }

        $this->syncStatements();
    }

    public function syncStatements(): void
    {
        $converter = app(LegacyStatementConverter::class);
        $sanitizer = app(StatementSanitizer::class);
        $manifest = $this->loadManifest();

        ProblemBank::whereIn('code', self::CODES)
            ->with(['statement.assets'])
            ->get()
            ->each(function (ProblemBank $entry) use ($converter, $sanitizer, $manifest): void {
                $meta = $manifest[$entry->code] ?? null;
                $samples = $this->resolveSamples($entry, $meta);

                $statement = $entry->statement;
                if ($statement === null) {
                    $statement = ProblemStatement::create([
                        'html' => '',
                        'css' => null,
                        'created_by' => null,
                    ]);
                    $entry->statement_id = $statement->id;
                    $entry->save();
                }

                $asset = $this->syncVisualAsset($statement, $entry->code, $meta, null);
                $html = $this->buildProblemHtml($entry, $samples, $asset, $meta, $converter, $sanitizer);

                if ($html !== '') {
                    $statement->update(['html' => $html]);
                }
            });
    }

    /**
     * @param  array<string, mixed>|null  $meta
     * @return array<int, array{input: string, output: string, is_sample?: bool}>
     */
    private function resolveSamples(ProblemBank $entry, ?array $meta): array
    {
        if (is_array($meta) && ! empty($meta['samples']) && is_array($meta['samples'])) {
            return $meta['samples'];
        }

        if (filled($entry->sample_input) || filled($entry->sample_output)) {
            return [[
                'input' => (string) $entry->sample_input,
                'output' => (string) $entry->sample_output,
                'is_sample' => true,
            ]];
        }

        return [];
    }

    /**
     * @param  array<int, array{input: string, output: string, is_sample?: bool}>  $samples
     * @param  array<string, mixed>|null  $meta
     */
    public function buildProblemHtml(
        ProblemBank $entry,
        array $samples,
        ?ProblemAsset $asset,
        ?array $meta,
        LegacyStatementConverter $converter,
        StatementSanitizer $sanitizer
    ): string {
        $baseSections = [
            ['key' => 'description', 'title' => 'Descrição', 'text' => $entry->description, 'pre' => false],
            ['key' => 'input', 'title' => 'Entrada', 'text' => $entry->input_description, 'pre' => false],
            ['key' => 'output', 'title' => 'Saída', 'text' => $entry->output_description, 'pre' => false],
            ['key' => 'notes', 'title' => 'Limites', 'text' => $entry->notes, 'pre' => false],
        ];

        $html = $converter->buildStructuredHtml($baseSections);

        if ($asset !== null) {
            $assetUrl = route('problem-assets.show', ['uuid' => $asset->uuid], false);
            $visualKind = ($meta['visual_kind'] ?? '') === 'ilustracao' ? 'Ilustração' : 'Diagrama';
            $alt = htmlspecialchars("{$visualKind} — {$entry->code}: {$entry->name}", ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $caption = htmlspecialchars("{$visualKind} de apoio da questão {$entry->code}", ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $figure = "<figure class=\"statement-figure\"><img src=\"{$assetUrl}\" alt=\"{$alt}\" loading=\"lazy\"><figcaption>{$caption}</figcaption></figure>";

            if (str_contains($html, '</section>')) {
                $pos = strpos($html, '</section>');
                if ($pos !== false) {
                    $html = substr($html, 0, $pos).$figure.substr($html, $pos);
                }
            } else {
                $html .= "\n".$figure;
            }
        }

        if ($samples !== []) {
            $sampleBlocks = [];
            foreach ($samples as $idx => $sample) {
                $num = $idx + 1;
                $inEsc = htmlspecialchars(trim((string) ($sample['input'] ?? '')), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $outEsc = htmlspecialchars(trim((string) ($sample['output'] ?? '')), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $sampleBlocks[] = "<div class=\"statement-example\"><h3>Exemplo {$num}</h3><p><strong>Entrada {$num}</strong></p><pre><code>{$inEsc}</code></pre><p><strong>Saída {$num}</strong></p><pre><code>{$outEsc}</code></pre></div>";
            }

            $html .= "\n".'<section data-section="examples"><h2>Exemplos</h2>'.implode("\n", $sampleBlocks).'</section>';
        }

        return $sanitizer->sanitizeHtml($html);
    }

    /**
     * @param  array<string, mixed>|null  $meta
     */
    public function syncVisualAsset(ProblemStatement $statement, string $code, ?array $meta, ?int $uploadedBy): ?ProblemAsset
    {
        $assetFile = $meta['asset_file'] ?? "{$code}.png";
        $sourcePath = database_path("seeders/prova_final/assets/{$assetFile}");

        if (! File::exists($sourcePath)) {
            return null;
        }

        $hash12 = substr((string) hash_file('sha256', $sourcePath), 0, 12);
        $diskPath = "problem-assets/prova-final/{$code}-{$hash12}.png";

        if (! Storage::disk('local')->exists($diskPath)) {
            Storage::disk('local')->put($diskPath, File::get($sourcePath));
        }

        $existing = $statement->assets()
            ->where('disk_path', $diskPath)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        // Remove assets anteriores deste statement que não correspondem ao novo hash
        $statement->assets()->delete();

        return ProblemAsset::create([
            'uuid' => (string) Str::uuid(),
            'statement_id' => $statement->id,
            'disk_path' => $diskPath,
            'original_name' => "{$code}.png",
            'mime_type' => 'image/png',
            'size_bytes' => (int) File::size($sourcePath),
            'uploaded_by' => $uploadedBy,
        ]);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function loadManifest(): array
    {
        $manifestPath = database_path('seeders/prova_final/manifest.json');
        if (! File::exists($manifestPath)) {
            return [];
        }

        return json_decode((string) File::get($manifestPath), true) ?? [];
    }

    /**
     * Fallback compatível com SQLite (ex.: PHPUnit :memory:) quando o driver não é MySQL.
     */
    private function seedViaEloquentFallback(string $sqlPath): void
    {
        $sql = File::get($sqlPath);
        preg_match_all(
            "/INSERT INTO problem_bank.*?VALUES\s*\(\s*'([^']+)',\s*'((?:[^'\\\\]|\\\\.)*)',\s*'((?:[^'\\\\]|\\\\.)*)',\s*'((?:[^'\\\\]|\\\\.)*)',\s*'((?:[^'\\\\]|\\\\.)*)',\s*'((?:[^'\\\\]|\\\\.)*)',\s*'((?:[^'\\\\]|\\\\.)*)',\s*'((?:[^'\\\\]|\\\\.)*)',\s*(\d+),\s*(\d+),\s*'((?:[^'\\\\]|\\\\.)*)',\s*NULL,\s*'([^']+)',\s*'((?:[^'\\\\]|\\\\.)*)'/s",
            $sql,
            $matches,
            PREG_SET_ORDER
        );

        foreach ($matches as $m) {
            $unescape = static fn (string $v): string => str_replace(["\\'", '\\\\', '\\n'], ["'", '\\', "\n"], $v);

            ProblemBank::updateOrCreate(
                ['code' => $unescape($m[1])],
                [
                    'name' => $unescape($m[2]),
                    'description' => $unescape($m[3]),
                    'input_description' => $unescape($m[4]),
                    'output_description' => $unescape($m[5]),
                    'sample_input' => $unescape($m[6]),
                    'sample_output' => $unescape($m[7]),
                    'notes' => $unescape($m[8]),
                    'time_limit' => (int) $m[9],
                    'memory_limit' => (int) $m[10],
                    'source' => $unescape($m[11]),
                    'difficulty' => $m[12],
                    'tags' => json_decode($unescape($m[13]), true) ?? [],
                    'is_active' => true,
                ]
            );
        }
    }
}
