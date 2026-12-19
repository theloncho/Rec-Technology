@extends('layouts.app')
@section('title', $registering ? 'Crear cuenta' : 'Iniciar sesión')
@section('content')
<section class="shell section">
    <form class="panel login-panel customer-panel" method="post"
          action="{{ route($registering ? 'customer.register.store' : 'customer.login.store') }}">
        @csrf
        <span class="login-icon"><x-icon name="user" size="25" /></span>
        <h1>{{ $registering ? 'Crear cuenta' : 'Iniciar sesión' }}</h1>

        @if($registering)
            <div class="field">
                <label for="name">Nombre</label>
                <input id="name" name="name" type="text" autocomplete="name" maxlength="120" value="{{ old('name') }}" required
                       @if($errors->has('name')) aria-invalid="true" @endif>
            </div>
        @endif
        <div class="field">
            <label for="email">Correo electrónico</label>
            <input id="email" name="email" type="email" autocomplete="username" maxlength="150" value="{{ old('email') }}" required
                   @if($errors->has('email')) aria-invalid="true" @endif>
        </div>
        <div class="field">
            <label for="password">Contraseña</label>
            <input id="password" name="password" type="password" autocomplete="{{ $registering ? 'new-password' : 'current-password' }}"
                   maxlength="72" required @if($registering) minlength="12" aria-describedby="password-hint" @endif
                   @if($errors->has('password')) aria-invalid="true" @endif>
            @if($registering)
                <span id="password-hint" class="form-hint">Usa al menos 12 caracteres.</span>
            @endif
        </div>
        @if($registering)
            <div class="field">
                <label for="password_confirmation">Repite la contraseña</label>
                <input id="password_confirmation" name="password_confirmation" type="password"
                       autocomplete="new-password" minlength="12" maxlength="72" required>
            </div>
            <p class="form-hint">Consulta cómo usamos tus datos en el <a href="{{ route('privacy') }}">aviso de privacidad</a>.</p>
        @endif
        <button class="button button-dark full" type="submit">
            {{ $registering ? 'Crear cuenta' : 'Ingresar' }} <x-icon />
        </button>
        <p class="customer-switch">
            {{ $registering ? '¿Ya tienes una cuenta?' : '¿Todavía no tienes cuenta?' }}
            <a href="{{ route($registering ? 'customer.login' : 'customer.register') }}">
                {{ $registering ? 'Inicia sesión' : 'Regístrate' }}
            </a>
        </p>
    </form>
</section>
@endsection
