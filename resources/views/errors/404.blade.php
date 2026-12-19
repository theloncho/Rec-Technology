@extends('layouts.app')
@section('title', 'Página no disponible')
@section('content')
<section class="shell section empty-state"><span class="eyebrow">404 / NO DISPONIBLE</span><h1>No encontramos esta página.</h1><p>El producto o la información que buscas no están disponibles desde este enlace.</p><a class="button button-dark" href="{{ route('catalog') }}">Volver al catálogo <x-icon /></a></section>
@endsection
