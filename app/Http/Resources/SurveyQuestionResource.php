<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SurveyQuestionResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'prompt' => $this->prompt,
            'description' => $this->description,
            'options' => $this->options,
            'config' => $this->config,
            'required' => $this->required,
            'allow_justification' => $this->allow_justification,
            'sort_order' => $this->sort_order,
        ];
    }
}
