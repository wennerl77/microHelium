<?php

namespace App\Models\Concerns;

use App\Models\ProblemStatement;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait HasProblemStatement
{
    /** @return BelongsTo<ProblemStatement, $this> */
    public function statement(): BelongsTo
    {
        return $this->belongsTo(ProblemStatement::class, 'statement_id');
    }
}
