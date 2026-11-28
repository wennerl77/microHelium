<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Receita fixa de prova (N1/N2/N3 e Aquecimento). Nao e um contest: o agendamento
 * (App\Services\ExamScheduler) copia suas questoes para um contest novo.
 */
class ExamTemplate extends Model
{
    protected $fillable = ['code', 'name', 'level', 'phase', 'duration', 'penalty', 'freeze_minutes'];

    protected $casts = [
        'level' => 'integer',
        'phase' => 'integer',
        'duration' => 'integer',
        'penalty' => 'integer',
        'freeze_minutes' => 'integer',
    ];

    public function isLevelAgnostic(): bool
    {
        return $this->level === null;
    }

    public function effectivePhase(): int
    {
        return $this->phase ?? ($this->isLevelAgnostic() ? 0 : 1);
    }

    /** @return BelongsToMany<ProblemBank, $this> */
    public function problems(): BelongsToMany
    {
        return $this->belongsToMany(ProblemBank::class, 'exam_template_problems', 'exam_template_id', 'problem_bank_id')
            ->withPivot('position')
            ->orderByPivot('position');
    }

    /** @return HasMany<Contest, $this> */
    public function contests(): HasMany
    {
        return $this->hasMany(Contest::class);
    }
}
