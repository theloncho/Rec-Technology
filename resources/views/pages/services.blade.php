@extends('layouts.app')
@section('title', 'Servicios')
@section('content')
<section class="shell section"><div class="page-heading"><span class="eyebrow">NUESTROS SERVICIOS</span><h1>Tecnología que responde<br>a tus necesidades.</h1><p>Desde una solución de software hasta la elección de tecnología para tu organización.</p></div>@include('partials.services')<div class="inline-cta"><p>¿Tienes un proyecto en mente?</p><a class="button button-dark" href="{{ route('contact') }}">Conversemos <x-icon /></a></div></section>
@endsection
