@props(['product', 'query' => []])
<article class="product-card">
    <a class="product-art" href="{{ route('product', ['id' => $product['id']] + $query) }}" tabindex="-1" aria-hidden="true">
        <img src="{{ $product['image'] }}{{ str_starts_with($product['image'], '/assets/') ? '?v=20261121' : '' }}" alt="" width="400" height="300" loading="lazy">
        <span class="product-art-arrow"><x-icon /></span>
    </a>
    <div class="product-info">
        <span class="stock {{ $product['stock'] > 0 ? '' : 'stock-empty' }}"><i></i>{{ $product['stock'] > 0 ? 'Disponible' : 'Agotado' }}</span>
        <h3><a href="{{ route('product', ['id' => $product['id']] + $query) }}">{{ $product['name'] }}</a></h3>
        <p class="price">{{ \App\Services\Shop::money($product['price_cents']) }}</p>
    </div>
</article>
