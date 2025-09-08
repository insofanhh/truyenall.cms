<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReadingHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'story_id',
        'chapter_slug',
        'chapter_number',
    ];

    /**
     * Get the user that owns the reading history.
     */
    public function user(): BelongsTo
{
    return $this->belongsTo(User::class, 'user_id');
}

    /**
     * Get the story that owns the reading history.
     */
    public function story(): BelongsTo
{
    return $this->belongsTo(Story::class, 'story_id');
}
}