<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuizAttempt extends Model
{
    protected $fillable = [
        'user_id',
        'quiz_id',
        'score',
        'correct_answers',
        'total_questions',
        'started_at',
        'completed_at',
        'status',
    ];

    protected $appends = [
        'is_passed',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Menentukan apakah percobaan kuis memenuhi nilai kelulusan.
     */
    public function getIsPassedAttribute(): ?bool
    {
        if ($this->status !== 'completed') {
            return null;
        }

        if (! $this->relationLoaded('quiz') || ! $this->quiz) {
            return null;
        }

        return (float) $this->score >= (float) $this->quiz->passing_score;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(AttemptAnswer::class, 'attempt_id');
    }
}
