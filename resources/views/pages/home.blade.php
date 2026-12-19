@extends('layouts.app')
@section('content')
<section class="shell hero">
    <div class="hero-copy">
        <div class="eyebrow"><span class="tiny-cross">+</span> SOLUCIONES PARA TU SIGUIENTE PASO</div>
        <h1>{{ $site['hero_title'] }}</h1>
        <p>{{ $site['hero_description'] }}</p>
        <div class="hero-actions"><a class="button button-dark" href="{{ route('catalog') }}">Explorar la tienda <x-icon /></a><a class="text-link" href="{{ route('services') }}">Conoce nuestros servicios <x-icon size="16" /></a></div>
        <div class="hero-note"><span class="note-line"></span>Personas, ideas y tecnología conectadas.</div>
    </div>
    <div class="hero-visual">
        @if($site['hero_image'])
            <img class="hero-banner" src="{{ route('media', basename($site['hero_image'])) }}" alt="Presentación de REC Technology" width="650" height="570">
        @else
            <img src="/assets/workspace.svg?v=20261121" alt="Ilustración de un espacio de trabajo con tecnología" width="650" height="570">
            <div class="visual-caption"><span class="visual-dot"></span> Tu siguiente idea empieza aquí <x-icon size="16" /></div>
        @endif
        <span class="visual-corner">REC / 01</span>
    </div>
</section>
<section class="service-band"><div class="shell service-band-inner"><span>TECNOLOGÍA CON PROPÓSITO</span><p>Soluciones de software <i>✳</i> Consultoría informática <i>✳</i> Productos tecnológicos</p></div></section>
<section class="shell section">
    <div class="section-top"><div><span class="eyebrow">LO QUE HACEMOS</span><h2>Una idea. Muchas posibilidades.</h2></div><a class="text-link" href="{{ route('services') }}">Ver servicios <x-icon size="17" /></a></div>
    @include('partials.services')
</section>
<section class="products-section"><div class="shell section">
    <div class="section-top"><div><span class="eyebrow">EXPLORA LA TIENDA</span><h2>Tu espacio, mejor equipado.</h2></div><a class="text-link" href="{{ route('catalog') }}">Ver catálogo completo <x-icon size="17" /></a></div>
    @if($products)<div class="product-grid">@foreach($products as $product)<x-product-card :product="$product" />@endforeach</div>@else<div class="empty-state"><p>El catálogo estará disponible cuando se restablezca la consulta de productos.</p><a class="text-link" href="{{ route('catalog') }}">Consultar disponibilidad <x-icon /></a></div>@endif
</div></section>
<section class="shell section"><div class="contact-banner"><div><span class="eyebrow">HAGAMOS QUE SUCEDA</span><h2>Cuéntanos qué tienes en mente.</h2><p>Conversemos sobre la tecnología que necesita tu proyecto.</p></div><a class="button button-red" href="{{ route('contact') }}">Hablemos de tu proyecto <x-icon /></a></div></section>
@endsection
