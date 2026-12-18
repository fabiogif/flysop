<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Survey extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PUBLISHED,
        self::STATUS_CLOSED,
    ];

    protected $fillable = [
        'tenant_id',
        'title',
        'description',
        'public_token',
        'is_active',
        'status',
        'confirmation_message',
        'collect_email',
        'limit_one_response',
        'shuffle_questions',
        'opens_at',
        'closes_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'collect_email' => 'boolean',
        'limit_one_response' => 'boolean',
        'shuffle_questions' => 'boolean',
        'opens_at' => 'datetime',
        'closes_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Survey $survey) {
            if (empty($survey->public_token)) {
                $survey->public_token = (string) Str::uuid();
            }
        });
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function sections()
    {
        return $this->hasMany(SurveySection::class)->orderBy('position')->orderBy('id');
    }

    public function questions()
    {
        return $this->hasMany(SurveyQuestion::class)->orderBy('sort_order')->orderBy('id');
    }

    public function responses()
    {
        return $this->hasMany(SurveyResponse::class)->orderByDesc('submitted_at');
    }

    public function publicUrl(): string
    {
        return route('public.surveys.show', $this->public_token);
    }

    public function scopeAccepting($query)
    {
        $now = now();

        return $query
            ->where('is_active', true)
            ->where('status', self::STATUS_PUBLISHED)
            ->where(function ($inner) use ($now) {
                $inner->whereNull('opens_at')->orWhere('opens_at', '<=', $now);
            })
            ->where(function ($inner) use ($now) {
                $inner->whereNull('closes_at')->orWhere('closes_at', '>=', $now);
            });
    }

    public function acceptsResponses(): bool
    {
        if (!$this->is_active || $this->status !== self::STATUS_PUBLISHED) {
            return false;
        }

        $now = now();
        if ($this->opens_at && $now->lt($this->opens_at)) {
            return false;
        }
        if ($this->closes_at && $now->gt($this->closes_at)) {
            return false;
        }

        return true;
    }

    public function limitsOneResponse(): bool
    {
        return $this->limit_one_response ?? true;
    }

    public function descriptionHtml(): string
    {
        return app(\App\Services\Survey\HtmlSanitizer::class)->toHtml($this->description);
    }

    public function confirmationHtml(): string
    {
        $message = $this->confirmation_message ?: 'Sua resposta para “' . $this->title . '” foi registrada.';

        return app(\App\Services\Survey\HtmlSanitizer::class)->toHtml($message);
    }
}
