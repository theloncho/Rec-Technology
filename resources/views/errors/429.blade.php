@extends('layouts.app')
@section('title', 'Espera un momento')
@section('content')
<section class="shell section empty-state"><h1>Espera un momento.</h1><p>Se recibieron varios intentos seguidos. Espera un minuto antes de volver a intentar.</p><a class="button button-dark" href="{{ route('home') }}">Volver al inicio <x-icon /></a></section>
@endsection
