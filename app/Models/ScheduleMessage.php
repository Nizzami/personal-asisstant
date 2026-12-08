<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'schedule_id',
        'role',
        'content',
        'attachment_path',
        'attachment_name',
        'attachment_mime',
        'parsed_payload',
    ];

    protected function casts(): array
    {
        return [
            'parsed_payload' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }
}