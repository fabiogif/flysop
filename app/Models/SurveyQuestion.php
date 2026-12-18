<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SurveyQuestion extends Model
{
    use HasFactory;

    public const TYPE_TEXT = 'text';
    public const TYPE_SHORT_TEXT = 'short_text';
    public const TYPE_SINGLE_CHOICE = 'single_choice';
    public const TYPE_CHECKBOXES = 'checkboxes';
    public const TYPE_DROPDOWN = 'dropdown';
    public const TYPE_SCALE = 'scale';
    public const TYPE_RATING = 'rating';
    public const TYPE_CHOICE_GRID = 'choice_grid';
    public const TYPE_CHECKBOX_GRID = 'checkbox_grid';
    public const TYPE_NUMBER = 'number';
    public const TYPE_DATE = 'date';
    public const TYPE_TIME = 'time';
    public const TYPE_FILE = 'file';

    public const TYPES = [
        self::TYPE_TEXT,
        self::TYPE_SHORT_TEXT,
        self::TYPE_SINGLE_CHOICE,
        self::TYPE_CHECKBOXES,
        self::TYPE_DROPDOWN,
        self::TYPE_SCALE,
        self::TYPE_RATING,
        self::TYPE_CHOICE_GRID,
        self::TYPE_CHECKBOX_GRID,
        self::TYPE_NUMBER,
        self::TYPE_DATE,
        self::TYPE_TIME,
        self::TYPE_FILE,
    ];

    public const CHOICE_TYPES = [
        self::TYPE_SINGLE_CHOICE,
        self::TYPE_CHECKBOXES,
        self::TYPE_DROPDOWN,
    ];

    public const GRID_TYPES = [
        self::TYPE_CHOICE_GRID,
        self::TYPE_CHECKBOX_GRID,
    ];

    protected $fillable = [
        'survey_id',
        'section_id',
        'type',
        'prompt',
        'description',
        'image_path',
        'options',
        'config',
        'required',
        'allow_justification',
        'sort_order',
    ];

    protected $casts = [
        'options' => 'array',
        'config' => 'array',
        'required' => 'boolean',
        'allow_justification' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function survey()
    {
        return $this->belongsTo(Survey::class);
    }

    public function section()
    {
        return $this->belongsTo(SurveySection::class, 'section_id');
    }

    public function choiceOptions()
    {
        return $this->hasMany(SurveyQuestionOption::class, 'survey_question_id')->orderBy('position')->orderBy('id');
    }

    public function answers()
    {
        return $this->hasMany(SurveyAnswer::class);
    }

    public function responseFiles()
    {
        return $this->hasMany(SurveyResponseFile::class, 'survey_question_id');
    }

    /**
     * @return array<int, string>
     */
    public function optionLabels(string $axis = 'choice'): array
    {
        if ($this->relationLoaded('choiceOptions')) {
            $fromRows = $this->choiceOptions
                ->where('axis', $axis)
                ->sortBy('position')
                ->pluck('label')
                ->filter(fn ($label) => is_string($label) && $label !== '')
                ->values()
                ->all();
            if ($fromRows) {
                return $fromRows;
            }
        }

        if ($axis === 'choice') {
            return array_values(array_filter($this->options ?? [], fn ($option) => is_string($option) && $option !== ''));
        }

        $key = $axis === 'row' ? 'rows' : 'columns';
        $configured = ($this->config ?? [])[$key] ?? [];

        return array_values(array_filter($configured, fn ($option) => is_string($option) && $option !== ''));
    }

    /**
     * @return array<int, string>
     */
    public function otherLabels(): array
    {
        if ($this->relationLoaded('choiceOptions')) {
            $labels = $this->choiceOptions->where('is_other', true)->pluck('label')->filter()->values()->all();
            if ($labels) {
                return $labels;
            }
        }

        return !empty(($this->config ?? [])['allow_other']) ? ['Outro'] : [];
    }

    /**
     * @return array{0: int, 1: int}
     */
    public function scaleBounds(): array
    {
        $config = $this->config ?? [];
        $min = array_key_exists('min', $config) ? (int) $config['min'] : 1;
        $max = array_key_exists('max', $config) ? (int) $config['max'] : 5;
        if ($min >= $max) {
            return [1, 5];
        }

        return [$min, $max];
    }

    public function ratingMax(): int
    {
        $max = (int) (($this->config ?? [])['max'] ?? 5);

        return $max >= 1 ? $max : 5;
    }

    /**
     * @return array{0: int, 1: array<int, string>}
     */
    public function fileRules(): array
    {
        $config = $this->config ?? [];
        $maxKb = (int) ($config['max_kb'] ?? 5120);
        $mimes = $config['mimes'] ?? ['jpg', 'jpeg', 'png', 'pdf'];
        if (!is_array($mimes) || $mimes === []) {
            $mimes = ['jpg', 'jpeg', 'png', 'pdf'];
        }

        return [$maxKb > 0 ? $maxKb : 5120, array_values(array_map('strtolower', $mimes))];
    }

    public static function typeLabels(): array
    {
        return [
            self::TYPE_SHORT_TEXT => 'Resposta curta',
            self::TYPE_TEXT => 'Parágrafo',
            self::TYPE_SINGLE_CHOICE => 'Múltipla escolha',
            self::TYPE_CHECKBOXES => 'Caixas de seleção',
            self::TYPE_DROPDOWN => 'Lista suspensa',
            self::TYPE_FILE => 'Upload de arquivo',
            self::TYPE_SCALE => 'Escala linear',
            self::TYPE_RATING => 'Classificação',
            self::TYPE_CHOICE_GRID => 'Grade de múltipla escolha',
            self::TYPE_CHECKBOX_GRID => 'Grade de caixas de seleção',
            self::TYPE_DATE => 'Data',
            self::TYPE_TIME => 'Horário',
            self::TYPE_NUMBER => 'Número',
        ];
    }
}
