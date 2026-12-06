<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostEscalation extends Model
{
    protected $table = 'post_escalations';

    protected $fillable = [
        'post_id', 'reported_by', 'reviewed_by', 'agency',
        'reason', 'details', 'status',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
