<?php

namespace Database\Seeders;

use App\Models\ProblemAsset;
use App\Models\ProblemBank;
use App\Models\ProblemStatement;
use App\Services\Statements\LegacyStatementConverter;
use App\Services\Statements\StatementSanitizer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AquecimentoProblemBankSeeder extends Seeder
{
    /**
     * @var array<int, string>
     */
    public const CODES = ['AQ01', 'AQ02', 'AQ03'];

    /**
     * Carrega as 3 questões inéditas da Prova de Aquecimento em problem_bank
     * (idempotente, sem interferir na Fase Final).
     */
    public function run(): void
    {
        $manifest = $this->loadManifest();
        if ($manifest === []) {
            $this->command?->error('Manifesto do Aquecimento não encontrado em: '.database_path('seeders/prova_aquecimento/manifest.json'));

            return;
        }

        $this->command?->info('Carregando Prova de Aquecimento (AQ01..AQ03) no Problem Bank...');

        foreach (self::CODES as $code) {
            $meta = $manifest[$code] ?? null;
            if (! is_array($meta)) {
                throw new \RuntimeException("Metadados ausentes para {$code} no manifesto do Aquecimento.");
            }

            $samples = $meta['samples'] ?? [];
            $firstSample = $samples[0] ?? ['input' => '', 'output' => ''];

            ProblemBank::updateOrCreate(
                ['code' => $code],
                [
                    'name' => (string) ($meta['title'] ?? $code),
                    'description' => (string) ($meta['description'] ?? ''),
                    'input_description' => (string) ($meta['input_description'] ?? ''),
                    'output_description' => (string) ($meta['output_description'] ?? ''),
                    'sample_input' => (string) ($firstSample['input'] ?? ''),
                    'sample_output' => (string) ($firstSample['output'] ?? ''),
                    'notes' => (string) ($meta['notes'] ?? ''),
                    'time_limit' => (int) ($meta['time_limit'] ?? 5),
                    'memory_limit' => (int) ($meta['memory_limit'] ?? 256),
                    'source' => (string) ($meta['source'] ?? 'Maratona Turing 2026 - Aquecimento'),
                    'source_url' => null,
                    'difficulty' => (string) ($meta['difficulty'] ?? 'easy'),
                    'tags' => is_array($meta['tags'] ?? null) ? $meta['tags'] : [],
                    'is_active' => true,
                ]
            );
        }

        $this->syncStatements($manifest);
    }

    /**
     * @param  array<string, array<string, mixed>>|null  $manifest
     */
    public function syncStatements(?array $manifest = null): void
    {
        $converter = app(LegacyStatementConverter::class);
        $sanitizer = app(StatementSanitizer::class);
        $manifest ??= $this->loadManifest();

        ProblemBank::whereIn('code', self::CODES)
            ->with(['statement.assets'])
            ->get()
            ->each(function (ProblemBank $entry) use ($converter, $sanitizer, $manifest): void {
                $meta = $manifest[$entry->code] ?? null;
                $samples = is_array($meta['samples'] ?? null) ? $meta['samples'] : [];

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
                $html = $this->buildStatementHtml(
                    code: $entry->code,
                    name: $entry->name,
                    description: (string) $entry->description,
                    inputDescription: (string) $entry->input_description,
                    outputDescription: (string) $entry->output_description,
                    notes: (string) $entry->notes,
                    samples: $samples,
                    asset: $asset,
                    meta: $meta,
                    converter: $converter,
                    sanitizer: $sanitizer,
                    includeExamples: true,
                );

                if ($html !== '') {
                    $statement->update(['html' => $html]);
                }
            });
    }

    /**
     * @param  array<int, array{input: string, output: string, is_sample?: bool}>  $samples
     * @param  array<string, mixed>|null  $meta
     */
    public function buildStatementHtml(
        string $code,
        string $name,
        string $description,
        string $inputDescription,
        string $outputDescription,
        string $notes,
        array $samples,
        ?ProblemAsset $asset,
        ?array $meta,
        LegacyStatementConverter $converter,
        StatementSanitizer $sanitizer,
        bool $includeExamples = true
    ): string {
        $html = $converter->buildStructuredHtml([
            ['key' => 'description', 'title' => 'Descrição', 'text' => $description, 'pre' => false],
            ['key' => 'input', 'title' => 'Entrada', 'text' => $inputDescription, 'pre' => false],
            ['key' => 'output', 'title' => 'Saída', 'text' => $outputDescription, 'pre' => false],
            ['key' => 'notes', 'title' => 'Limites', 'text' => $notes, 'pre' => false],
        ]);

        if ($asset !== null) {
            $assetUrl = route('problem-assets.show', ['uuid' => $asset->uuid], false);
            $visualKind = ($meta['visual_kind'] ?? '') === 'ilustracao' ? 'Ilustração' : 'Diagrama';
            $alt = htmlspecialchars("{$visualKind} — {$code}: {$name}", ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $caption = htmlspecialchars("{$visualKind} de apoio da questão {$code}", ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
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

        if ($includeExamples && $samples !== []) {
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
        $sourcePath = database_path("seeders/prova_aquecimento/assets/{$assetFile}");

        if (! File::exists($sourcePath)) {
            return null;
        }

        $hash12 = substr((string) hash_file('sha256', $sourcePath), 0, 12);
        $diskPath = "problem-assets/prova-aquecimento/{$code}-{$hash12}.png";

        if (! Storage::disk('local')->exists($diskPath)) {
            Storage::disk('local')->put($diskPath, File::get($sourcePath));
        }

        $existing = $statement->assets()
            ->where('disk_path', $diskPath)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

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
        $manifestPath = database_path('seeders/prova_aquecimento/manifest.json');
        if (! File::exists($manifestPath)) {
            return [];
        }

        return json_decode((string) File::get($manifestPath), true) ?? [];
    }
}
