@extends('layouts.app')
@section('title', 'Sesión vencida')
@section('content')
<section class="shell section empty-state"><h1>La sesión del formulario venció.</h1><p>Vuelve a abrir la página y revisa tu selección antes de continuar.</p><a class="button button-dark" href="{{ route('cart') }}">Revisar carrito <x-icon /></a></section>
@endsection
