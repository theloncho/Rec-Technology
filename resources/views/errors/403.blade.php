@extends('layouts.app')
@section('title', 'Acceso restringido')
@section('content')
<section class="shell section empty-state"><x-icon name="lock" size="38" /><h1>Este acceso está restringido.</h1><p>Se necesita una cuenta con permisos de administración.</p><a class="button button-dark" href="{{ route('home') }}">Volver al inicio <x-icon /></a></section>
@endsection
