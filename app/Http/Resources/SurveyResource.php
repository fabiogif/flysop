<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SurveyResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'public_token' => $this->public_token,
            'is_active' => $this->is_active,
            'status' => $this->status,
            'collect_email' => (bool) $this->collect_email,
            'limit_one_response' => (bool) ($this->limit_one_response ?? true),
            'opens_at' => optional($this->opens_at)->toIso8601String(),
            'closes_at' => optional($this->closes_at)->toIso8601String(),
            'confirmation_message' => $this->confirmation_message,
            'answered' => (bool) $this->answered,
            'questions' => SurveyQuestionResource::collection($this->whenLoaded('questions')),
            'sections' => SurveySectionResource::collection($this->whenLoaded('sections')),
        ];
    }
}
