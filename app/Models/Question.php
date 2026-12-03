<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    public const TYPE_SINGLE = 'single';
    public const TYPE_MULTIPLE = 'multiple';
    public const TYPE_SCALE = 'scale';
    public const TYPE_TEXT = 'text';

    protected $fillable = [
        'poll_id',
        'type',
        'text',
        'is_required',
        'sort_order',
        'min_choices',
        'max_choices',
        'scale_max',
        'condition_question_id',
        'condition_option_id',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'sort_order' => 'integer',
            'min_choices' => 'integer',
            'max_choices' => 'integer',
            'scale_max' => 'integer',
        ];
    }

    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('sort_order');
    }

    public function conditionQuestion(): BelongsTo
    {
        return $this->belongsTo(Question::class, 'condition_question_id');
    }

    public function conditionOption(): BelongsTo
    {
        return $this->belongsTo(QuestionOption::class, 'condition_option_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ResponseAnswer::class);
    }

    public function hasOptions(): bool
    {
        return in_array($this->type, [self::TYPE_SINGLE, self::TYPE_MULTIPLE], true);
    }
}
