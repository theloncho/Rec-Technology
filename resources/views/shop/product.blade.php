@extends('layouts.app')
@section('title', $product['name'])
@section('content')
<section class="shell section"><a class="back-link" href="{{ route('catalog', request()->only('q', 'category')) }}"><x-icon name="arrow-left" size="16" /> Volver al catálogo</a><div class="product-detail"><div class="detail-art"><img src="{{ $product['image'] }}{{ str_starts_with($product['image'], '/assets/') ? '?v=20261121' : '' }}" alt="Ilustración de {{ $product['name'] }}" width="600" height="450"></div><div class="detail-copy"><span class="eyebrow">TECNOLOGÍA PARA TU DÍA A DÍA</span><h1>{{ $product['name'] }}</h1><span class="stock {{ $product['stock'] ? '' : 'stock-empty' }}"><i></i>{{ $product['stock'] ? 'Disponible para solicitar' : 'Agotado' }}</span><p class="detail-price">{{ \App\Services\Shop::money($product['price_cents']) }}</p><p class="detail-description">{{ $product['description'] }}</p>
@if($product['stock'] && !$availableToAdd)
    <div class="product-note">
        <x-icon name="bag" size="17" />
        <p>Ya tienes todas las unidades disponibles en el carrito. <a class="text-link" href="{{ route('cart') }}">Ver mi carrito</a></p>
    </div>
@else
    <form method="post" action="{{ route('cart.update', $product['id']) }}" class="add-form">
        @csrf
        <input type="hidden" name="action" value="add">
        <label for="quantity">Cantidad</label>
        <div>
            <input type="number" name="quantity" id="quantity" min="1" max="{{ max(1, $availableToAdd) }}" step="1" value="1" required @disabled(!$availableToAdd)>
            <button class="button button-dark" type="submit" @disabled(!$availableToAdd)>
                <x-icon name="bag" />{{ $availableToAdd ? 'Agregar al carrito' : 'Sin disponibilidad' }}
            </button>
        </div>
    </form>
@endif
<div class="product-note"><x-icon name="check" size="17" /><p>Revisa tu selección antes de confirmar el pedido. Los precios y la disponibilidad se verifican nuevamente al enviarlo.</p></div></div></div></section>
@endsection
