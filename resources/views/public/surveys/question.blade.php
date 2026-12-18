@php
    $type = $question->type;
    $options = $question->optionLabels();
    $otherLabels = $question->otherLabels();
    [$scaleMin, $scaleMax] = $question->scaleBounds();
    $posted = old('answers.'.$question->id);
    $otherOpen = (bool) old('other.'.$question->id);
    if (is_array($posted)) {
        $otherOpen = $otherOpen || count(array_intersect($posted, $otherLabels)) > 0;
    } elseif (is_string($posted)) {
        $otherOpen = $otherOpen || in_array($posted, $otherLabels, true);
    }
@endphp
<fieldset class="ciop-survey-field {{ $errors->has('answers.'.$question->id) ? 'is-invalid' : '' }}" data-question>
    <legend>
        {{ $question->prompt }}
        @if ($question->required)<span class="req" aria-hidden="true">*</span>@endif
    </legend>
    @if ($question->description)
        <p class="ciop-survey-hint">{!! app(\App\Services\Survey\HtmlSanitizer::class)->toHtml($question->description) !!}</p>
    @endif
    @if ($question->image_path)
        <img src="{{ asset('storage/'.$question->image_path) }}" alt="" class="ciop-survey-question-image">
    @endif

    @if ($type === 'short_text')
        <input type="text" name="answers[{{ $question->id }}]" maxlength="255"
            value="{{ old('answers.'.$question->id) }}" {{ $question->required ? 'required' : '' }}>
    @elseif ($type === 'text')
        <textarea name="answers[{{ $question->id }}]" rows="3" {{ $question->required ? 'required' : '' }}>{{ old('answers.'.$question->id) }}</textarea>
    @elseif ($type === 'number')
        <input type="text" inputmode="decimal" pattern="-?[0-9]+([.,][0-9]+)?" maxlength="30"
            name="answers[{{ $question->id }}]" value="{{ old('answers.'.$question->id) }}"
            {{ $question->required ? 'required' : '' }}>
    @elseif ($type === 'date')
        <input type="date" name="answers[{{ $question->id }}]" value="{{ old('answers.'.$question->id) }}"
            {{ $question->required ? 'required' : '' }}>
    @elseif ($type === 'time')
        <input type="time" name="answers[{{ $question->id }}]" value="{{ old('answers.'.$question->id) }}"
            {{ $question->required ? 'required' : '' }}>
    @elseif ($type === 'file')
        <input type="file" name="answers[{{ $question->id }}]" accept=".jpg,.jpeg,.png,.pdf"
            {{ $question->required ? 'required' : '' }}>
    @elseif (in_array($type, ['single_choice', 'dropdown'], true))
        @if ($type === 'dropdown')
            <select name="answers[{{ $question->id }}]" {{ $question->required ? 'required' : '' }}>
                <option value="">Selecione</option>
                @foreach ($options as $option)
                    <option value="{{ $option }}" {{ old('answers.'.$question->id) === $option ? 'selected' : '' }}>{{ $option }}</option>
                @endforeach
            </select>
        @else
            <div class="ciop-survey-choices">
                @foreach ($options as $option)
                    <label class="ciop-survey-choice">
                        <input type="radio" name="answers[{{ $question->id }}]" value="{{ $option }}"
                            {{ old('answers.'.$question->id) === $option ? 'checked' : '' }}
                            {{ $question->required ? 'required' : '' }}>
                        <span>{{ $option }}</span>
                    </label>
                @endforeach
            </div>
        @endif
        @if ($otherLabels)
            <input type="text" class="ciop-survey-other" name="other[{{ $question->id }}]" maxlength="255" placeholder="Descreva"
                data-labels='@json($otherLabels)' value="{{ old('other.'.$question->id) }}" {{ $otherOpen ? '' : 'hidden' }}>
        @endif
        @if ($question->allow_justification)
            <label class="ciop-survey-hint" for="justification-{{ $question->id }}">Justificativa (opcional)</label>
            <textarea id="justification-{{ $question->id }}" name="justifications[{{ $question->id }}]" rows="2" maxlength="2000">{{ old('justifications.'.$question->id) }}</textarea>
        @endif
    @elseif ($type === 'checkboxes')
        <div class="ciop-survey-choices">
            @foreach ($options as $option)
                <label class="ciop-survey-choice">
                    <input type="checkbox" name="answers[{{ $question->id }}][]" value="{{ $option }}"
                        {{ in_array($option, (array) old('answers.'.$question->id, []), true) ? 'checked' : '' }}>
                    <span>{{ $option }}</span>
                </label>
            @endforeach
        </div>
        @if ($otherLabels)
            <input type="text" class="ciop-survey-other" name="other[{{ $question->id }}]" maxlength="255" placeholder="Descreva"
                data-labels='@json($otherLabels)' value="{{ old('other.'.$question->id) }}" {{ $otherOpen ? '' : 'hidden' }}>
        @endif
    @elseif ($type === 'scale')
        <div class="ciop-survey-scale" role="radiogroup" aria-label="Escala de {{ $scaleMin }} a {{ $scaleMax }}">
            @for ($i = $scaleMin; $i <= $scaleMax; $i++)
                <label>
                    <input type="radio" name="answers[{{ $question->id }}]" value="{{ $i }}"
                        {{ (string) old('answers.'.$question->id) === (string) $i ? 'checked' : '' }}
                        {{ $question->required ? 'required' : '' }}>
                    <span>{{ $i }}</span>
                </label>
            @endfor
        </div>
    @elseif ($type === 'rating')
        <div class="ciop-survey-scale" role="radiogroup" aria-label="Nota de 1 a {{ $question->ratingMax() }}">
            @for ($i = 1; $i <= $question->ratingMax(); $i++)
                <label>
                    <input type="radio" name="answers[{{ $question->id }}]" value="{{ $i }}"
                        {{ (string) old('answers.'.$question->id) === (string) $i ? 'checked' : '' }}
                        {{ $question->required ? 'required' : '' }}>
                    <span>{{ $i }}</span>
                </label>
            @endfor
        </div>
    @elseif ($type === 'choice_grid')
        <div class="ciop-survey-grid">
            @foreach ($question->optionLabels('row') as $row)
                <p class="ciop-survey-hint">{{ $row }}</p>
                @foreach ($question->optionLabels('column') as $column)
                    <label class="ciop-survey-choice">
                        <input type="radio" name="answers[{{ $question->id }}][{{ $row }}]" value="{{ $column }}"
                            {{ old('answers.'.$question->id.'.'.$row) === $column ? 'checked' : '' }}>
                        <span>{{ $column }}</span>
                    </label>
                @endforeach
            @endforeach
        </div>
    @elseif ($type === 'checkbox_grid')
        <div class="ciop-survey-grid">
            @foreach ($question->optionLabels('row') as $row)
                <p class="ciop-survey-hint">{{ $row }}</p>
                @foreach ($question->optionLabels('column') as $column)
                    <label class="ciop-survey-choice">
                        <input type="checkbox" name="answers[{{ $question->id }}][{{ $row }}][]" value="{{ $column }}">
                        <span>{{ $column }}</span>
                    </label>
                @endforeach
            @endforeach
        </div>
    @endif

    @error('answers.'.$question->id)
        <p class="ciop-survey-error">{{ $message }}</p>
    @enderror
</fieldset>
