<?php

namespace App\Services\Survey\QuestionTypes;

use App\Models\SurveyQuestion;
use Illuminate\Http\UploadedFile;

class FileType extends AbstractQuestionType
{
    public function key(): string
    {
        return SurveyQuestion::TYPE_FILE;
    }

    public function isEmpty($value): bool
    {
        return !$value instanceof UploadedFile;
    }

    public function error(SurveyQuestion $question, $value, ?string $other = null): ?string
    {
        if (!$value instanceof UploadedFile || !$value->isValid()) {
            return 'Envie um arquivo válido.';
        }

        [$maxKb, $mimes] = $question->fileRules();
        $extension = strtolower($value->getClientOriginalExtension());
        if (!in_array($extension, $mimes, true)) {
            return 'Tipo de arquivo não permitido.';
        }

        if ($value->getSize() > $maxKb * 1024) {
            return 'O arquivo passa do tamanho permitido.';
        }

        return null;
    }

    public function normalize(SurveyQuestion $question, $value, ?string $other = null): array
    {
        /** @var UploadedFile $value */
        return $this->stored($value->getClientOriginalName(), [
            'name' => $value->getClientOriginalName(),
            'mime' => $value->getClientMimeType(),
            'size' => $value->getSize(),
        ]);
    }

    public function rules(SurveyQuestion $question): array
    {
        [$maxKb, $mimes] = $question->fileRules();

        return ['file', 'max:' . $maxKb, 'mimes:' . implode(',', $mimes)];
    }
}
