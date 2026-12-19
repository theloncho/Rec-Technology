@extends('layouts.app')
@section('title', 'Consulta no disponible')
@section('content')
<section class="shell section empty-state"><span class="eyebrow">INTÉNTALO NUEVAMENTE</span><h1>No pudimos consultar la información.</h1><p>El servicio comercial no está disponible en este momento. Tu selección permanece en la sesión.</p><div class="hero-actions"><a class="button button-dark" href="{{ url()->current() }}">Volver a intentar <x-icon /></a><a class="text-link" href="{{ route('home') }}">Ir al inicio</a></div></section>
@endsection
