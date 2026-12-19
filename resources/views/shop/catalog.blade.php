@extends('layouts.app')
@section('title', 'Tienda')
@section('content')
<section class="shell section catalog-section">
    <div class="catalog-heading"><div><span class="eyebrow">REC TECHNOLOGY / CATÁLOGO</span><h1>Encuentra tu próxima solución.</h1><p>Explora tecnología y accesorios disponibles para tu proyecto.</p></div><span class="catalog-counter">{{ count($products) }} {{ count($products) === 1 ? 'producto' : 'productos' }}</span></div>
    <div class="store-layout">
        <aside class="category-sidebar" aria-label="Categorías del catálogo">
            <div class="category-sidebar-heading"><span class="eyebrow">EXPLORAR</span><h2>Categorías</h2></div>
            <div class="category-list"><a href="{{ route('catalog', array_filter(['q' => $q])) }}" @class(['category-chip', 'selected' => !$category]) @if(!$category) aria-current="true" @endif><span>Todos los productos</span><x-icon size="16" /></a>@foreach($categories as $c)<a href="{{ route('catalog', array_filter(['q' => $q, 'category' => $c['id']])) }}" @class(['category-chip', 'selected' => $category === $c['id']]) @if($category === $c['id']) aria-current="true" @endif><span>{{ $c['name'] }}</span><x-icon size="16" /></a>@endforeach</div>
            <div class="category-sidebar-note"><span class="sidebar-note-mark">+</span><p>¿No encuentras lo que buscas? Escríbenos y te orientamos.</p><a class="text-link" href="{{ route('contact') }}">Contactar <x-icon size="15" /></a></div>
        </aside>
        <div class="store-results">
            <form class="search-form" action="{{ route('catalog') }}" method="get" role="search"><label class="sr-only" for="q">Buscar productos</label><x-icon name="search" /><input id="q" type="search" name="q" value="{{ $q }}" placeholder="Busca mouse, teclado, almacenamiento…" maxlength="100">@if($category)<input type="hidden" name="category" value="{{ $category }}">@endif<button class="button button-dark" type="submit">Buscar <x-icon size="17" /></button></form>
            @if($q)<div class="search-result"><span>Resultados para <strong>“{{ $q }}”</strong></span><a href="{{ route('catalog', array_filter(['category' => $category])) }}">Limpiar búsqueda ×</a></div>@else<div class="store-results-head"><span>Productos para explorar</span><span>{{ $category ? 'Categoría seleccionada' : 'Catálogo completo' }}</span></div>@endif
            @if(count($products))<div class="product-grid">@foreach($products as $product)<x-product-card :product="$product" :query="array_filter(['q' => $q, 'category' => $category])" />@endforeach</div>@else<div class="empty-state"><x-icon name="search" size="38" /><h2>No encontramos productos.</h2><p>Prueba con otra palabra o consulta otra categoría.</p><a class="button button-dark" href="{{ route('catalog') }}">Ver todos los productos <x-icon /></a></div>@endif
        </div>
    </div>
</section>
@endsection
