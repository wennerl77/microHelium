<?php

namespace App\Models;

use App\Services\Statements\StatementSanitizer;
use Helium\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProblemStatement extends Model
{
    use HasFactory;

    protected $fillable = [
        'html',
        'css',
        'created_by',
    ];

    /** @return HasMany<ProblemAsset, $this> */
    public function assets(): HasMany
    {
        return $this->hasMany(ProblemAsset::class, 'statement_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }

    /**
     * Retorna um resumo em texto puro a partir do HTML do enunciado,
     * evitando que palavras de blocos adjacentes sejam concatenadas.
     */
    public function plainSummary(int $limit = 160): string
    {
        $html = (string) $this->html;
        if (trim($html) === '') {
            return '';
        }

        $sanitized = app(StatementSanitizer::class)->sanitizeHtml($html);
        if ($sanitized === '') {
            return '';
        }

        // Garante espaço entre tags de bloco antes de remover marcação HTML.
        $spaced = preg_replace('/<\/(?:p|div|section|article|h[1-6]|li|tr|blockquote|pre)>|<br\s*\/?>/iu', ' ', $sanitized) ?? $sanitized;
        $text = strip_tags($spaced);
        $decoded = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = trim(preg_replace('/\s+/u', ' ', $decoded) ?? $decoded);

        if ($normalized === '') {
            return '';
        }

        return Str::limit($normalized, $limit);
    }

    /**
     * Clona o enunciado e seus assets vinculados de forma independente
     * (por exemplo, ao publicar um exercício do Polygon para uma prova ou banco).
     */
    public function duplicate(?int $createdBy = null): self
    {
        return DB::transaction(function () use ($createdBy): self {
            $ownerId = $createdBy ?? $this->created_by;

            $copy = self::create([
                'html' => $this->html,
                'css' => $this->css,
                'created_by' => $ownerId,
            ]);

            $this->loadMissing('assets');

            $updatedHtml = $copy->html;
            $htmlChanged = false;

            foreach ($this->assets as $asset) {
                $newUuid = (string) Str::uuid();

                ProblemAsset::create([
                    'uuid' => $newUuid,
                    'statement_id' => $copy->id,
                    'disk_path' => $asset->disk_path,
                    'original_name' => $asset->original_name,
                    'mime_type' => $asset->mime_type,
                    'size_bytes' => $asset->size_bytes,
                    'uploaded_by' => $createdBy ?? $asset->uploaded_by,
                ]);

                if ($asset->uuid !== '' && str_contains($updatedHtml, $asset->uuid)) {
                    $updatedHtml = str_replace($asset->uuid, $newUuid, $updatedHtml);
                    $htmlChanged = true;
                }
            }

            if ($htmlChanged) {
                $copy->update(['html' => $updatedHtml]);
            }

            return $copy->load('assets');
        });
    }
}
