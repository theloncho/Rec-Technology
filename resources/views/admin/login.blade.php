@extends('layouts.app')
@section('title', 'Administración')
@section('content')
<section class="shell section"><form class="panel login-panel" method="post" action="{{ route('login.store') }}">@csrf<span class="login-icon"><x-icon name="lock" size="27" /></span><span class="eyebrow">ADMINISTRACIÓN WEB</span><h1>Bienvenido de nuevo.</h1><p class="muted">Ingresa para actualizar los contenidos comerciales.</p><div class="field"><label for="email">Correo electrónico</label><input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username" required></div><div class="field"><label for="password">Contraseña</label><input type="password" id="password" name="password" autocomplete="current-password" required></div><button class="button button-dark full" type="submit">Ingresar al panel <x-icon /></button></form></section>
@endsection
