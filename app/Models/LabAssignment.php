<?php

namespace App\Models;

use Helium\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabAssignment extends Model
{
    protected $fillable = [
        'site_id',
        'lab_id',
        'user_id',
        'pc_number',
        'assigned_by',
    ];

    protected $casts = [
        'site_id' => 'integer',
        'lab_id' => 'integer',
        'user_id' => 'integer',
        'pc_number' => 'integer',
        'assigned_by' => 'integer',
    ];

    /** @return BelongsTo<Site, $this> */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /** @return BelongsTo<Lab, $this> */
    public function lab(): BelongsTo
    {
        return $this->belongsTo(Lab::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by', 'user_id');
    }
}
