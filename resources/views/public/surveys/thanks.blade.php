@extends('public.surveys.layout')

@section('title', 'Obrigado')

@section('content')
    <article class="ciop-survey-card ciop-survey-card-center">
        <h1>Obrigado!</h1>
        @if (!empty($alreadyAnswered))
            <p class="ciop-survey-lead">Você já respondeu “{{ $survey->title }}”. Cada pessoa pode responder uma vez.</p>
        @else
            <div class="ciop-survey-lead">{!! $survey->confirmationHtml() !!}</div>
        @endif
    </article>
@endsection
