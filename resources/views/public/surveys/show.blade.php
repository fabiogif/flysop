@extends('public.surveys.layout')

@section('title', $survey->title)

@section('content')
    <article class="ciop-survey-card">
        <h1>{{ $survey->title }}</h1>
        @if ($survey->description)
            <div class="ciop-survey-lead">{!! $survey->descriptionHtml() !!}</div>
        @endif

        @if ($errors->any())
            <div class="ciop-survey-alert" role="alert">
                Verifique as respostas destacadas abaixo.
            </div>
        @endif

        @php
            $sections = $survey->sections;
            $useSections = $sections->isNotEmpty() && $sections->contains(fn ($section) => $section->questions->isNotEmpty());
        @endphp

        <form method="POST" action="{{ route('public.surveys.store', $survey->public_token) }}" class="ciop-survey-form" enctype="multipart/form-data" id="survey-form">
            @csrf
            @if ($survey->collect_email)
                <label class="ciop-survey-field" for="respondent_email">
                    <span>E-mail</span>
                    <input id="respondent_email" type="email" name="respondent_email" maxlength="255" required value="{{ old('respondent_email') }}">
                </label>
                @error('respondent_email')
                    <p class="ciop-survey-error">{{ $message }}</p>
                @enderror
            @endif

            @if ($useSections && $sections->count() > 1)
                <p class="ciop-survey-progress" id="survey-progress">Parte <span id="survey-step-label">1</span> de {{ $sections->count() }}</p>
                <div class="ciop-survey-progress-track" aria-hidden="true"><span id="survey-step-bar"></span></div>
            @endif

            @if ($useSections)
                @foreach ($sections as $section)
                    <section class="ciop-survey-section" data-section>
                        @if ($sections->count() > 1 || $section->title !== 'Perguntas')
                            <h2>{{ $section->title }}</h2>
                        @endif
                        @foreach ($section->questions as $question)
                            @include('public.surveys.question', ['question' => $question])
                        @endforeach
                    </section>
                @endforeach
            @else
                @foreach ($survey->questions as $question)
                    @include('public.surveys.question', ['question' => $question])
                @endforeach
            @endif

            <div class="ciop-survey-hp" aria-hidden="true">
                <label for="company_website">Site</label>
                <input id="company_website" type="text" name="company_website" tabindex="-1" autocomplete="off">
            </div>

            <div class="ciop-survey-nav">
                <button type="button" class="ciop-survey-secondary" id="survey-prev" hidden>Anterior</button>
                <button type="button" class="ciop-survey-submit" id="survey-next" hidden>Próxima</button>
                <button type="submit" class="ciop-survey-submit" id="survey-send">Enviar respostas</button>
            </div>
        </form>
    </article>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('survey-form');
    if (!form) return;
    form.querySelectorAll('[data-question]').forEach(function (field) {
        var box = field.querySelector('.ciop-survey-other');
        if (!box) return;
        var labels = [];
        try { labels = JSON.parse(box.getAttribute('data-labels') || '[]'); } catch (e) { labels = []; }
        function sync() {
            var open = false;
            field.querySelectorAll('input[type="checkbox"], input[type="radio"]').forEach(function (input) {
                if (input.checked && labels.indexOf(input.value) !== -1) open = true;
            });
            var select = field.querySelector('select');
            if (select && labels.indexOf(select.value) !== -1) open = true;
            box.hidden = !open;
        }
        field.addEventListener('change', sync);
        sync();
    });
    var sections = form.querySelectorAll('[data-section]');
    if (sections.length < 2) return;
    var index = 0;
    var prev = document.getElementById('survey-prev');
    var next = document.getElementById('survey-next');
    var send = document.getElementById('survey-send');
    var label = document.getElementById('survey-step-label');
    var bar = document.getElementById('survey-step-bar');
    function paint() {
        sections.forEach(function (section, i) {
            section.hidden = i !== index;
        });
        prev.hidden = index === 0;
        next.hidden = index === sections.length - 1;
        send.hidden = index !== sections.length - 1;
        if (label) label.textContent = String(index + 1);
        if (bar) bar.style.width = (((index + 1) / sections.length) * 100) + '%';
    }
    prev.addEventListener('click', function () { if (index > 0) { index -= 1; paint(); } });
    next.addEventListener('click', function () {
        var current = sections[index];
        if (current && typeof current.querySelector === 'function') {
            var invalid = current.querySelector(':invalid');
            if (invalid && typeof invalid.reportValidity === 'function') {
                invalid.reportValidity();
                return;
            }
        }
        if (index < sections.length - 1) { index += 1; paint(); }
    });
    form.addEventListener('submit', function () {
        sections.forEach(function (section) { section.hidden = false; });
    });
    paint();
})();
</script>
@endpush
