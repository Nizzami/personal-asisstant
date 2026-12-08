<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Schedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'notes',
        'starts_at',
        'ends_at',
        'remind_at',
        'location',
        'attachment_path',
        'attachment_name',
        'attachment_mime',
        'category',
        'urgency',
        'importance',
        'priority_score',
        'priority_level',
        'status',
        'reminded_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'remind_at' => 'datetime',
            'reminded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ScheduleMessage::class);
    }

    public function actions(): HasMany
    {
        return $this->hasMany(ScheduleAction::class);
    }
}