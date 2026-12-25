@extends('layouts.public')

@section('title', \App\Support\Registration::STEPS[$step][1] . " — pré-inscription")

@section('content')
@include('public.registration._head', ['title' => "Ma pré-inscription · " . $r->reference, 'season' => $r->season])

<div class="rg cd-data">
    <div class="container-lg py-4">
        @include('public.registration._steps')

        @if ($errors->any())
            <div class="alert alert-danger" role="alert"><strong>À corriger :</strong>
                <ul class="mb-0">@foreach (collect($errors->all())->unique() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <h2 class="rg-title">{{ \App\Support\Registration::STEPS[$step][1] }}</h2>

        @include('public.registration.steps.' . $step)
    </div>
</div>
@endsection

@include('public.registration._styles')
