<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShortLink extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'poll_id',
        'code',
        'name',
        'max_responses',
        'expires_at',
        'is_active',
        'clicks_count',
        'responses_count',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
            'max_responses' => 'integer',
            'clicks_count' => 'integer',
            'responses_count' => 'integer',
        ];
    }

    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class)->withTrashed();
    }

    public function responses(): HasMany
    {
        return $this->hasMany(PollResponse::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isLimitReached(): bool
    {
        return $this->max_responses !== null && $this->responses_count >= $this->max_responses;
    }

    public function statusLabel(): string
    {
        if (!$this->is_active) {
            return 'неактивна';
        }
        if ($this->isExpired()) {
            return 'истёк срок';
        }
        if ($this->isLimitReached()) {
            return 'лимит исчерпан';
        }

        return 'активна';
    }

    public function conversionFormatted(): string
    {
        if ($this->clicks_count <= 0) {
            return '—';
        }

        return number_format(($this->responses_count / $this->clicks_count) * 100, 1, '.', '') . ' %';
    }

    public function remainingLimit(): string
    {
        if ($this->max_responses === null) {
            return '∞';
        }

        return (string) max(0, $this->max_responses - $this->responses_count);
    }
}
