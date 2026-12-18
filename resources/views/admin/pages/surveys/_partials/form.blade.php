@include('admin.includes.alerts')

@php
    $existingQuestions = old('questions');
    if ($existingQuestions === null && isset($survey)) {
        $existingQuestions = $survey->questions->map(function ($q) {
            $config = $q->config ?? [];
            return [
                'id' => $q->id,
                'section_id' => $q->section_id,
                'section_title' => optional($q->section)->title ?: 'Perguntas',
                'type' => $q->type,
                'prompt' => $q->prompt,
                'description' => $q->description,
                'required' => $q->required ? '1' : '0',
                'allow_justification' => $q->allow_justification ? '1' : '0',
                'allow_other' => !empty($config['allow_other']) ? '1' : '0',
                'options' => is_array($q->options) ? implode("\n", $q->options) : '',
                'grid_rows' => implode("\n", $config['rows'] ?? []),
                'grid_columns' => implode("\n", $config['columns'] ?? []),
                'scale_min' => $config['min'] ?? 1,
                'scale_max' => $config['max'] ?? 5,
            ];
        })->values()->all();
    }
    if (empty($existingQuestions)) {
        $existingQuestions = [[
            'type' => 'text',
            'prompt' => '',
            'required' => '1',
            'section_title' => 'Perguntas',
            'options' => '',
        ]];
    }
    $status = old('status', isset($survey) ? ($survey->status ?: ($survey->is_active ? 'published' : 'closed')) : 'published');
@endphp

<div class="card occurrence-form-section">
    <div class="card-header"><h3 class="card-title mb-0">Dados da pesquisa</h3></div>
    <div class="card-body">
        <div class="form-group">
            <label for="title">Título <span class="text-danger">*</span></label>
            <input type="text" name="title" id="title" class="form-control {{ $errors->has('title') ? 'is-invalid' : '' }}"
                value="{{ old('title', $survey->title ?? '') }}" required>
            @error('title') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
        </div>
        <div class="form-group">
            <label for="description">Descrição</label>
            <div class="mb-1">
                <button type="button" class="btn btn-xs btn-outline-secondary survey-format" data-tag="strong">Negrito</button>
                <button type="button" class="btn btn-xs btn-outline-secondary survey-format" data-tag="em">Itálico</button>
                <button type="button" class="btn btn-xs btn-outline-secondary" id="survey-format-link">Link</button>
            </div>
            <textarea name="description" id="description" rows="3" class="form-control {{ $errors->has('description') ? 'is-invalid' : '' }}">{{ old('description', $survey->description ?? '') }}</textarea>
            <small class="form-text text-muted">Negrito, itálico e link. O resto do HTML é descartado ao salvar.</small>
            @error('description') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
        </div>
        <div class="form-row">
            <div class="form-group col-md-4">
                <label for="status">Status</label>
                <select name="status" id="status" class="form-control">
                    <option value="draft" {{ $status === 'draft' ? 'selected' : '' }}>Rascunho</option>
                    <option value="published" {{ $status === 'published' ? 'selected' : '' }}>Publicada</option>
                    <option value="closed" {{ $status === 'closed' ? 'selected' : '' }}>Encerrada</option>
                </select>
            </div>
            <div class="form-group col-md-4">
                <label for="opens_at">Abre em</label>
                <input type="datetime-local" name="opens_at" id="opens_at" class="form-control"
                    value="{{ old('opens_at', isset($survey) && $survey->opens_at ? $survey->opens_at->format('Y-m-d\TH:i') : '') }}">
            </div>
            <div class="form-group col-md-4">
                <label for="closes_at">Encerra em</label>
                <input type="datetime-local" name="closes_at" id="closes_at" class="form-control"
                    value="{{ old('closes_at', isset($survey) && $survey->closes_at ? $survey->closes_at->format('Y-m-d\TH:i') : '') }}">
            </div>
        </div>
        <div class="form-group">
            <label for="confirmation_message">Mensagem de confirmação</label>
            <textarea name="confirmation_message" id="confirmation_message" rows="2" class="form-control">{{ old('confirmation_message', $survey->confirmation_message ?? '') }}</textarea>
        </div>
        <div class="custom-control custom-checkbox">
            <input type="hidden" name="collect_email" value="0">
            <input type="checkbox" class="custom-control-input" id="collect_email" name="collect_email" value="1"
                {{ old('collect_email', isset($survey) && $survey->collect_email ? '1' : '0') == '1' ? 'checked' : '' }}>
            <label class="custom-control-label" for="collect_email">Coletar e-mail (desligado por padrão)</label>
        </div>
        <div class="custom-control custom-checkbox">
            <input type="hidden" name="limit_one_response" value="0">
            <input type="checkbox" class="custom-control-input" id="limit_one_response" name="limit_one_response" value="1"
                {{ old('limit_one_response', isset($survey) ? ($survey->limit_one_response ? '1' : '0') : '1') == '1' ? 'checked' : '' }}>
            <label class="custom-control-label" for="limit_one_response">Limitar a 1 resposta por pessoa</label>
        </div>
        <div class="custom-control custom-checkbox">
            <input type="hidden" name="shuffle_questions" value="0">
            <input type="checkbox" class="custom-control-input" id="shuffle_questions" name="shuffle_questions" value="1"
                {{ old('shuffle_questions', isset($survey) && $survey->shuffle_questions ? '1' : '0') == '1' ? 'checked' : '' }}>
            <label class="custom-control-label" for="shuffle_questions">Embaralhar perguntas dentro da seção</label>
        </div>
    </div>
</div>

<div class="card occurrence-form-section">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0">Perguntas</h3>
        <button type="button" class="btn btn-sm btn-outline-primary" id="survey-add-question">
            <i class="fas fa-plus"></i> Adicionar pergunta
        </button>
    </div>
    <div class="card-body">
        @error('questions') <div class="alert alert-danger py-2">{{ $message }}</div> @enderror
        <div id="survey-questions" data-initial='@json($existingQuestions)'></div>
        <template id="survey-question-template">
            <div class="survey-question-card border rounded p-3 mb-3" draggable="true">
                <input type="hidden" class="survey-id">
                <input type="hidden" class="survey-section-id">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <strong class="survey-question-label">Pergunta</strong>
                    <div>
                        <button type="button" class="btn btn-sm btn-outline-secondary survey-up" title="Subir">↑</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary survey-down" title="Descer">↓</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary survey-duplicate" title="Duplicar">Duplicar</button>
                        <button type="button" class="btn btn-sm btn-outline-danger survey-remove-question" title="Remover"><i class="fas fa-trash"></i></button>
                    </div>
                </div>
                <div class="form-group">
                    <label>Seção</label>
                    <input type="text" class="form-control survey-section-title" value="Perguntas">
                </div>
                <div class="form-row">
                    <div class="form-group col-md-8">
                        <label>Enunciado <span class="text-danger">*</span></label>
                        <input type="text" class="form-control survey-prompt" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label>Tipo <span class="text-danger">*</span></label>
                        <select class="form-control survey-type" required>
                            @foreach (\App\Models\SurveyQuestion::typeLabels() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Descrição da pergunta</label>
                    <input type="text" class="form-control survey-description">
                </div>
                <div class="form-group">
                    <label>Imagem da pergunta</label>
                    <input type="file" class="form-control-file survey-image" accept="image/*">
                </div>
                <div class="form-group survey-options-group" style="display:none;">
                    <label>Opções (uma por linha)</label>
                    <textarea class="form-control survey-options" rows="3" placeholder="Opção A&#10;Opção B"></textarea>
                    <div class="custom-control custom-checkbox mt-2 survey-justification-wrap">
                        <input type="checkbox" class="custom-control-input survey-justification">
                        <label class="custom-control-label">Permitir justificativa</label>
                    </div>
                    <div class="custom-control custom-checkbox survey-other-wrap">
                        <input type="checkbox" class="custom-control-input survey-other">
                        <label class="custom-control-label">Incluir opção Outro</label>
                    </div>
                </div>
                <div class="form-row survey-scale-group" style="display:none;">
                    <div class="form-group col-md-6">
                        <label>Início da escala</label>
                        <input type="number" class="form-control survey-scale-min" min="0" max="10" value="1">
                    </div>
                    <div class="form-group col-md-6">
                        <label>Fim da escala</label>
                        <input type="number" class="form-control survey-scale-max" min="1" max="10" value="5">
                    </div>
                </div>
                <div class="survey-grid-group" style="display:none;">
                    <div class="form-group">
                        <label>Linhas (uma por linha)</label>
                        <textarea class="form-control survey-grid-rows" rows="2"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Colunas (uma por linha)</label>
                        <textarea class="form-control survey-grid-columns" rows="2"></textarea>
                    </div>
                </div>
                <p class="survey-file-hint text-muted small" style="display:none;">Arquivo: jpg, png ou pdf, até 5 MB.</p>
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input survey-required" checked>
                    <label class="custom-control-label">Obrigatória</label>
                </div>
            </div>
        </template>
    </div>
</div>

<div class="occurrence-form-actions">
    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Salvar</button>
    <a href="{{ route('surveys.index') }}" class="btn btn-outline-secondary">Cancelar</a>
</div>

<script>
(function () {
    var container = document.getElementById('survey-questions');
    var template = document.getElementById('survey-question-template');
    var addBtn = document.getElementById('survey-add-question');
    var description = document.getElementById('description');
    if (!container || !template || !addBtn) return;

    var choice = { single_choice: 1, checkboxes: 1, dropdown: 1 };
    var grid = { choice_grid: 1, checkbox_grid: 1 };
    var scale = { scale: 1, rating: 1 };

    function toggle(card) {
        var type = card.querySelector('.survey-type').value;
        card.querySelector('.survey-options-group').style.display = choice[type] ? 'block' : 'none';
        card.querySelector('.survey-justification-wrap').style.display = type === 'single_choice' ? '' : 'none';
        card.querySelector('.survey-scale-group').style.display = scale[type] ? 'flex' : 'none';
        card.querySelector('.survey-grid-group').style.display = grid[type] ? 'block' : 'none';
        card.querySelector('.survey-file-hint').style.display = type === 'file' ? 'block' : 'none';
    }

    function bindFlag(input, index, field) {
        input.name = 'questions[' + index + '][' + field + ']';
        input.value = '1';
        input.id = 'survey-' + field + '-' + index;
        if (input.nextElementSibling) input.nextElementSibling.htmlFor = input.id;
        var hidden = input.parentNode.querySelector('.survey-hidden-' + field);
        if (!hidden) {
            hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.className = 'survey-hidden-' + field;
            hidden.value = '0';
            input.parentNode.insertBefore(hidden, input);
        }
        hidden.name = input.name;
    }

    function reindex() {
        container.querySelectorAll('.survey-question-card').forEach(function (card, index) {
            card.querySelector('.survey-question-label').textContent = 'Pergunta ' + (index + 1);
            card.querySelector('.survey-id').name = 'questions[' + index + '][id]';
            card.querySelector('.survey-section-id').name = 'questions[' + index + '][section_id]';
            card.querySelector('.survey-section-title').name = 'questions[' + index + '][section_title]';
            card.querySelector('.survey-prompt').name = 'questions[' + index + '][prompt]';
            card.querySelector('.survey-description').name = 'questions[' + index + '][description]';
            card.querySelector('.survey-type').name = 'questions[' + index + '][type]';
            card.querySelector('.survey-options').name = 'questions[' + index + '][options]';
            card.querySelector('.survey-image').name = 'questions[' + index + '][image]';
            card.querySelector('.survey-scale-min').name = 'questions[' + index + '][scale_min]';
            card.querySelector('.survey-scale-max').name = 'questions[' + index + '][scale_max]';
            card.querySelector('.survey-grid-rows').name = 'questions[' + index + '][grid_rows]';
            card.querySelector('.survey-grid-columns').name = 'questions[' + index + '][grid_columns]';
            bindFlag(card.querySelector('.survey-required'), index, 'required');
            bindFlag(card.querySelector('.survey-justification'), index, 'allow_justification');
            bindFlag(card.querySelector('.survey-other'), index, 'allow_other');
        });
    }

    function snapshot(card) {
        return {
            type: card.querySelector('.survey-type').value,
            prompt: card.querySelector('.survey-prompt').value,
            description: card.querySelector('.survey-description').value,
            section_title: card.querySelector('.survey-section-title').value,
            options: card.querySelector('.survey-options').value,
            grid_rows: card.querySelector('.survey-grid-rows').value,
            grid_columns: card.querySelector('.survey-grid-columns').value,
            scale_min: card.querySelector('.survey-scale-min').value,
            scale_max: card.querySelector('.survey-scale-max').value,
            required: card.querySelector('.survey-required').checked ? '1' : '0',
            allow_justification: card.querySelector('.survey-justification').checked ? '1' : '0',
            allow_other: card.querySelector('.survey-other').checked ? '1' : '0'
        };
    }

    function move(card, direction) {
        var sibling = direction < 0 ? card.previousElementSibling : card.nextElementSibling;
        if (!sibling) return;
        if (direction < 0) container.insertBefore(card, sibling);
        else container.insertBefore(sibling, card);
        reindex();
    }

    function addQuestion(data) {
        data = data || { type: 'text', prompt: '', required: '1', section_title: 'Perguntas', options: '' };
        var card = template.content.cloneNode(true).querySelector('.survey-question-card');
        card.querySelector('.survey-id').value = data.id || '';
        card.querySelector('.survey-section-id').value = data.section_id || '';
        card.querySelector('.survey-section-title').value = data.section_title || 'Perguntas';
        card.querySelector('.survey-prompt').value = data.prompt || '';
        card.querySelector('.survey-description').value = data.description || '';
        card.querySelector('.survey-type').value = data.type || 'text';
        card.querySelector('.survey-options').value = data.options || '';
        card.querySelector('.survey-grid-rows').value = data.grid_rows || '';
        card.querySelector('.survey-grid-columns').value = data.grid_columns || '';
        card.querySelector('.survey-scale-min').value = data.scale_min || 1;
        card.querySelector('.survey-scale-max').value = data.scale_max || 5;
        card.querySelector('.survey-required').checked = data.required === true || data.required === '1' || data.required === 1;
        card.querySelector('.survey-justification').checked = data.allow_justification === true || data.allow_justification === '1' || data.allow_justification === 1;
        card.querySelector('.survey-other').checked = data.allow_other === true || data.allow_other === '1' || data.allow_other === 1;
        card.querySelector('.survey-type').addEventListener('change', function () { toggle(card); });
        card.querySelector('.survey-remove-question').addEventListener('click', function () {
            if (container.querySelectorAll('.survey-question-card').length <= 1) return;
            if (card.querySelector('.survey-id').value && !confirm('Remover esta pergunta? As respostas já recebidas para ela serão excluídas ao salvar.')) return;
            card.remove();
            reindex();
        });
        card.querySelector('.survey-duplicate').addEventListener('click', function () { addQuestion(snapshot(card)); });
        card.querySelector('.survey-up').addEventListener('click', function () { move(card, -1); });
        card.querySelector('.survey-down').addEventListener('click', function () { move(card, 1); });
        card.addEventListener('dragstart', function () { card.classList.add('is-dragging'); });
        card.addEventListener('dragend', function () { card.classList.remove('is-dragging'); reindex(); });
        container.appendChild(card);
        toggle(card);
        reindex();
    }

    container.addEventListener('dragover', function (event) {
        event.preventDefault();
        var dragging = container.querySelector('.is-dragging');
        var target = event.target.closest('.survey-question-card');
        if (!dragging || !target || dragging === target) return;
        var after = event.clientY > target.getBoundingClientRect().top + target.getBoundingClientRect().height / 2;
        container.insertBefore(dragging, after ? target.nextSibling : target);
    });

    addBtn.addEventListener('click', function () { addQuestion(); });

    document.querySelectorAll('.survey-format').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!description) return;
            var tag = button.getAttribute('data-tag');
            var start = description.selectionStart;
            var end = description.selectionEnd;
            var selected = description.value.slice(start, end) || 'texto';
            var wrapped = '<' + tag + '>' + selected + '</' + tag + '>';
            description.setRangeText(wrapped, start, end, 'end');
        });
    });
    var linkBtn = document.getElementById('survey-format-link');
    if (linkBtn && description) {
        linkBtn.addEventListener('click', function () {
            var url = window.prompt('Endereço do link (https://)');
            if (!url || url.indexOf('https://') !== 0 && url.indexOf('http://') !== 0) return;
            var start = description.selectionStart;
            var end = description.selectionEnd;
            var selected = description.value.slice(start, end) || url;
            description.setRangeText('<a href="' + url + '">' + selected + '</a>', start, end, 'end');
        });
    }

    var initial = [];
    try { initial = JSON.parse(container.getAttribute('data-initial') || '[]'); } catch (e) { initial = []; }
    if (!initial.length) initial = [{ type: 'text', prompt: '', required: '1', section_title: 'Perguntas' }];
    initial.forEach(addQuestion);
})();
</script>
