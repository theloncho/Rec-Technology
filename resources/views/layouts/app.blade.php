<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="REC TECHNOLOGY S.A.C.: soluciones de software, consultoría informática y productos tecnológicos en Chiclayo.">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tecnología para tus ideas') · REC TECHNOLOGY</title>
    <link rel="icon" type="image/svg+xml" href="/assets/favicon.svg?v=20261121">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<a class="skip-link" href="#contenido">Saltar al contenido</a>
<div class="announcement"><div class="shell"><span>{{ $site['announcement'] }}</span><span class="announcement-location"><x-icon name="pin" size="13" /> Chiclayo, Perú</span></div></div>
<header class="header">
    <div class="shell header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="REC Technology, inicio"><img class="brand-logo" src="/assets/rec-technology-logo.png?v=20261121-2" alt="REC Technology. Todo lo que necesitas es tecnología." width="359" height="181"></a>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-nav"><x-icon name="menu" /><span class="sr-only">Abrir menú</span></button>
        <nav class="main-nav" id="main-nav" aria-label="Navegación principal">
            @foreach(['home' => 'Inicio', 'services' => 'Servicios', 'about' => 'Nosotros', 'catalog' => 'Tienda', 'order.status' => 'Estado de pedido', 'contact' => 'Contacto'] as $name => $label)
                <a href="{{ route($name) }}" @class(['active' => request()->routeIs($name) || ($name === 'catalog' && request()->routeIs('product'))]) @if(request()->routeIs($name)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        @php
            $accountRoute = match (true) {
                (bool) auth()->user()?->is_admin => 'admin.content',
                auth()->check() => 'customer.account',
                default => 'customer.login',
            };
            $accountLabel = match ($accountRoute) {
                'admin.content' => 'Administración',
                'customer.account' => 'Mi cuenta',
                default => 'Iniciar sesión',
            };
        @endphp
        <a class="account-link" href="{{ route($accountRoute) }}" aria-label="{{ $accountLabel }}">
            <x-icon name="user" size="21" /><span>{{ $accountLabel }}</span>
        </a>
        <a class="cart-link" href="{{ route('cart') }}" aria-label="Ver carrito, {{ array_sum(session('cart', [])) }} unidades"><x-icon name="bag" /><span class="cart-label">Carrito</span><span class="cart-count">{{ array_sum(session('cart', [])) }}</span></a>
    </div>
</header>
@if(config('commerce.driver') === 'demo')
<div class="demo-strip"><span class="demo-dot"></span>Demostración local <span class="demo-detail">· Productos, importes y pedidos de ejemplo</span></div>
@endif
<main id="contenido">
    @if(session('success') || session('warning') || $errors->any())
    <div class="shell alerts" aria-live="polite">
        @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
        @if(session('warning'))<div class="alert alert-warning" role="alert">{{ session('warning') }}</div>@endif
        @if($errors->any())<div class="alert alert-error" role="alert"><strong>Revisa la información:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    </div>
    @endif
    @yield('content')
</main>
<footer class="footer">
    <div class="shell footer-main">
        <div><a class="brand footer-brand" href="{{ route('home') }}" aria-label="REC Technology, inicio"><img class="brand-logo" src="/assets/rec-technology-logo-inverse.png?v=20261121-2" alt="REC Technology. Todo lo que necesitas es tecnología." width="359" height="181"></a><p>Software, asesoría y tecnología.<br>Desde Chiclayo, para tu próximo proyecto.</p></div>
        <div><span class="footer-label">Explora</span><a href="{{ route('services') }}">Nuestros servicios</a><a href="{{ route('catalog') }}">Catálogo de productos</a><a href="{{ route('order.status') }}">Consultar estado de pedido</a><a href="{{ route('about') }}">Sobre REC Technology</a></div>
        <div><span class="footer-label">Conversemos</span><a href="mailto:{{ $site['contact_email'] }}">{{ $site['contact_email'] }}</a><a href="tel:{{ preg_replace('/[^0-9+]/', '', $site['contact_phone']) }}">{{ $site['contact_phone'] }}</a><p class="footer-address">{{ $site['contact_address'] }}</p></div>
    </div>
    <div class="shell footer-bottom"><span>© {{ date('Y') }} REC TECHNOLOGY S.A.C.</span><div><a href="{{ route('privacy') }}">Uso de datos</a><a href="{{ route('login') }}">Administración <span aria-hidden="true">↗</span></a></div></div>
</footer>
</body>
</html>
