<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('problem_statements', function (Blueprint $table) {
            $table->id();
            $table->longText('html');
            $table->longText('css')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->foreign('created_by')->references('user_id')->on('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('problem_assets', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('statement_id')->constrained('problem_statements')->cascadeOnDelete();
            $table->string('disk_path', 500);
            $table->string('original_name', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->unsignedInteger('uploaded_by')->nullable();
            $table->foreign('uploaded_by')->references('user_id')->on('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('polygon_exercises', function (Blueprint $table) {
            $table->foreignId('statement_id')->nullable()->after('id')->constrained('problem_statements')->nullOnDelete();
        });

        Schema::table('problem_bank', function (Blueprint $table) {
            $table->foreignId('statement_id')->nullable()->after('id')->constrained('problem_statements')->nullOnDelete();
        });

        Schema::table('problems', function (Blueprint $table) {
            $table->foreignId('statement_id')->nullable()->after('id')->constrained('problem_statements')->nullOnDelete();
        });

        $this->migrateLegacyStatements();
    }

    public function down(): void
    {
        Schema::table('problems', function (Blueprint $table) {
            $table->dropConstrainedForeignId('statement_id');
        });

        Schema::table('problem_bank', function (Blueprint $table) {
            $table->dropConstrainedForeignId('statement_id');
        });

        Schema::table('polygon_exercises', function (Blueprint $table) {
            $table->dropConstrainedForeignId('statement_id');
        });

        Schema::dropIfExists('problem_assets');
        Schema::dropIfExists('problem_statements');
    }

    private function migrateLegacyStatements(): void
    {
        $now = now();

        DB::table('polygon_exercises')
            ->orderBy('id')
            ->chunkById(100, function ($exercises) use ($now): void {
                foreach ($exercises as $exercise) {
                    $html = $this->buildStructuredHtml([
                        ['key' => 'description', 'title' => 'Descrição', 'text' => $exercise->description, 'pre' => false],
                        ['key' => 'input', 'title' => 'Entrada', 'text' => $exercise->input_description, 'pre' => false],
                        ['key' => 'output', 'title' => 'Saída', 'text' => $exercise->output_description, 'pre' => false],
                        ['key' => 'notes', 'title' => 'Observações', 'text' => $exercise->notes, 'pre' => false],
                    ]);

                    if ($html === '') {
                        continue;
                    }

                    $statementId = DB::table('problem_statements')->insertGetId([
                        'html' => $html,
                        'css' => null,
                        'created_by' => $exercise->created_by,
                        'created_at' => $exercise->created_at ?? $now,
                        'updated_at' => $exercise->updated_at ?? $now,
                    ]);

                    DB::table('polygon_exercises')
                        ->where('id', $exercise->id)
                        ->update(['statement_id' => $statementId]);
                }
            });

        DB::table('problem_bank')
            ->orderBy('id')
            ->chunkById(100, function ($entries) use ($now): void {
                foreach ($entries as $entry) {
                    $html = $this->buildStructuredHtml([
                        ['key' => 'description', 'title' => 'Descrição', 'text' => $entry->description, 'pre' => false],
                        ['key' => 'input', 'title' => 'Entrada', 'text' => $entry->input_description, 'pre' => false],
                        ['key' => 'output', 'title' => 'Saída', 'text' => $entry->output_description, 'pre' => false],
                        ['key' => 'sample_input', 'title' => 'Exemplo de Entrada', 'text' => $entry->sample_input, 'pre' => true],
                        ['key' => 'sample_output', 'title' => 'Exemplo de Saída', 'text' => $entry->sample_output, 'pre' => true],
                        ['key' => 'notes', 'title' => 'Observações', 'text' => $entry->notes, 'pre' => false],
                    ]);

                    if ($html === '') {
                        continue;
                    }

                    $statementId = DB::table('problem_statements')->insertGetId([
                        'html' => $html,
                        'css' => null,
                        'created_by' => null,
                        'created_at' => $entry->created_at ?? $now,
                        'updated_at' => $entry->updated_at ?? $now,
                    ]);

                    DB::table('problem_bank')
                        ->where('id', $entry->id)
                        ->update(['statement_id' => $statementId]);
                }
            });

        DB::table('problems')
            ->orderBy('id')
            ->chunkById(100, function ($problems) use ($now): void {
                foreach ($problems as $problem) {
                    $html = $this->buildStructuredHtml([
                        ['key' => 'description', 'title' => null, 'text' => $problem->description, 'pre' => false],
                    ]);

                    if ($html === '') {
                        continue;
                    }

                    $statementId = DB::table('problem_statements')->insertGetId([
                        'html' => $html,
                        'css' => null,
                        'created_by' => null,
                        'created_at' => $problem->created_at ?? $now,
                        'updated_at' => $problem->updated_at ?? $now,
                    ]);

                    DB::table('problems')
                        ->where('id', $problem->id)
                        ->update(['statement_id' => $statementId]);
                }
            });
    }

    /**
     * @param  array<int, array{key: string, title: ?string, text: ?string, pre: bool}>  $sections
     */
    private function buildStructuredHtml(array $sections): string
    {
        $parts = [];

        foreach ($sections as $section) {
            $raw = trim((string) ($section['text'] ?? ''));
            if ($raw === '') {
                continue;
            }

            $heading = $section['title'] !== null
                ? '<h2>'.htmlspecialchars($section['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</h2>'
                : '';

            $body = $section['pre']
                ? '<pre><code>'.htmlspecialchars($raw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</code></pre>'
                : $this->textToParagraphs($raw);

            $parts[] = sprintf(
                '<section data-section="%s">%s%s</section>',
                htmlspecialchars($section['key'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                $heading,
                $body
            );
        }

        return implode("\n", $parts);
    }

    private function textToParagraphs(string $text): string
    {
        $blocks = preg_split('/\R{2,}/u', $text) ?: [$text];
        $paragraphs = [];

        foreach ($blocks as $block) {
            $block = trim($block);
            if ($block === '') {
                continue;
            }

            $escaped = htmlspecialchars($block, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $escaped = preg_replace('/\R/u', '<br>', $escaped) ?? $escaped;
            $paragraphs[] = '<p>'.$escaped.'</p>';
        }

        return implode('', $paragraphs);
    }
};
