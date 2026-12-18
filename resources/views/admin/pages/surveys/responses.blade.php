@extends('adminlte::page')

@section('title', 'Respostas da Pesquisa')

@section('content_header')
    @include('admin.includes.page-header', [
        'title' => 'Respostas',
        'subtitle' => $survey->title,
        'breadcrumbs' => [
            ['label' => 'Painel de Controle', 'url' => route('admin.index')],
            ['label' => 'Pesquisas', 'url' => route('surveys.index')],
            ['label' => $survey->title, 'url' => route('surveys.show', $survey->id)],
            ['label' => 'Respostas'],
        ],
        'actionsHtml' => '<a href="'.e(route('surveys.responses.pdf', ['id' => $survey->id] + array_filter($period))).'" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm mr-1"><i class="fas fa-print"></i> Imprimir respostas</a>'
            .'<a href="'.route('surveys.show', $survey->id).'" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left"></i> Voltar</a>',
    ])
@stop

@section('content')
    @include('admin.includes.alerts')

    <form method="GET" action="{{ route('surveys.responses', $survey->id) }}" class="card mb-3">
        <div class="card-body d-flex flex-wrap align-items-end">
            <div class="form-group mb-2 mr-2">
                <label for="date_from" class="small mb-1">De</label>
                <input type="date" id="date_from" name="date_from" class="form-control form-control-sm" value="{{ $period['date_from'] ?? '' }}">
            </div>
            <div class="form-group mb-2 mr-2">
                <label for="date_to" class="small mb-1">Até</label>
                <input type="date" id="date_to" name="date_to" class="form-control form-control-sm" value="{{ $period['date_to'] ?? '' }}">
            </div>
            <div class="mb-2">
                <button type="submit" class="btn btn-info btn-sm"><i class="fas fa-filter"></i> Filtrar</button>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('surveys.responses.export', ['id' => $survey->id, 'format' => 'csv'] + ($period ?? [])) }}">CSV</a>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('surveys.responses.export', ['id' => $survey->id] + ($period ?? [])) }}">XLSX</a>
                @if (array_filter($period))
                    <a href="{{ route('surveys.responses', $survey->id) }}" class="btn btn-outline-secondary btn-sm">Limpar</a>
                @endif
            </div>
        </div>
    </form>

    <div class="card mb-3">
        <div class="card-header">Resumo por pergunta · {{ $responses->total() }} resposta(s)</div>
        <div class="card-body">
            @foreach ($summary as $item)
                <div class="mb-3">
                    <strong>{{ $loop->iteration }}. {{ $item['question']->prompt }}</strong>
                    <small class="text-muted">
                        · {{ $item['total'] }} resposta(s)
                        @if ($item['average'] !== null) · média {{ number_format($item['average'], 2, ',', '') }} @endif
                    </small>
                    @if ($item['counts'])
                        <canvas class="survey-chart mt-2" width="480" height="140" data-counts='@json($item['counts'])'></canvas>
                    @endif
                    @foreach ($item['counts'] as $label => $count)
                        @php $percent = $item['total'] ? round($count * 100 / $item['total']) : 0; @endphp
                        <div class="d-flex align-items-center mt-1">
                            <span class="text-truncate" style="width: 30%;">{{ $label }}</span>
                            <div class="progress flex-grow-1 mx-2" style="height: 14px;">
                                <div class="progress-bar" role="progressbar" style="width: {{ $percent }}%;"
                                    aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <small style="width: 70px;" class="text-right">{{ $count }} ({{ $percent }}%)</small>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>

    @forelse ($responses as $response)
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Resposta #{{ $response->id }}</span>
                <span>
                    <small class="text-muted mr-2">
                        {{ $response->submitted_at ? $response->submitted_at->format('d/m/Y H:i') : '—' }}
                        @if ($response->ip)
                            · {{ $response->ip }}
                        @endif
                    </small>
                    <a href="{{ route('surveys.response.pdf', [$survey->id, $response->id]) }}" target="_blank" rel="noopener"
                        class="btn btn-outline-primary btn-sm" title="Imprimir esta resposta">
                        <i class="fas fa-print"></i><span class="sr-only">Imprimir resposta #{{ $response->id }}</span>
                    </a>
                    <form action="{{ route('surveys.response.destroy', [$survey->id, $response->id]) }}" method="POST" class="d-inline"
                        onsubmit="return confirm('Excluir esta resposta?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Excluir esta resposta">
                            <i class="far fa-trash-alt"></i><span class="sr-only">Excluir resposta #{{ $response->id }}</span>
                        </button>
                    </form>
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover ciop-table mb-0">
                        <thead>
                            <tr>
                                <th>Pergunta</th>
                                <th>Resposta</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($survey->questions as $question)
                                @php
                                    $answer = $response->answers->firstWhere('survey_question_id', $question->id);
                                @endphp
                                <tr>
                                    <td>{{ $question->prompt }}</td>
                                    <td>
                                        {{ $answer->value ?? '—' }}
                                        @foreach ($response->files->where('survey_question_id', $question->id) as $file)
                                            <div><a href="{{ route('surveys.files.download', [$survey->id, $file->id]) }}">{{ $file->original_name }}</a></div>
                                        @endforeach
                                        @if ($answer && $answer->justification)
                                            <div class="text-muted small">Justificativa: {{ $answer->justification }}</div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @empty
        <div class="card">
            <div class="card-body ciop-empty">Nenhuma resposta recebida ainda.</div>
        </div>
    @endforelse

    <div class="mt-2">
        {!! $responses->links() !!}
    </div>
    <script>
    document.querySelectorAll('.survey-chart').forEach(function (canvas) {
        var counts = {};
        try { counts = JSON.parse(canvas.getAttribute('data-counts') || '{}'); } catch (e) { return; }
        var labels = Object.keys(counts);
        if (!labels.length) return;
        var ctx = canvas.getContext('2d');
        var max = Math.max.apply(null, labels.map(function (label) { return counts[label]; }).concat([1]));
        var width = canvas.width;
        var height = canvas.height;
        var bar = Math.max(8, (width - 16) / labels.length - 8);
        ctx.clearRect(0, 0, width, height);
        labels.forEach(function (label, index) {
            var value = counts[label];
            var barHeight = Math.round((value / max) * (height - 28));
            var x = 8 + index * (bar + 8);
            ctx.fillStyle = '#0b4f4a';
            ctx.fillRect(x, height - 20 - barHeight, bar, barHeight);
            ctx.fillStyle = '#3a4a52';
            ctx.font = '11px sans-serif';
            ctx.fillText(String(value), x, height - 22 - barHeight);
        });
    });
    </script>
@endsection
