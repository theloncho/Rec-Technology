@extends('layouts.app')
@section('title', 'Mi cuenta')
@section('content')
<section class="shell section">
    <div class="page-heading compact">
        <h1>Mi cuenta</h1>
    </div>

    <div class="account-layout">
        <aside class="panel account-profile" aria-labelledby="account-profile-title">
            <h2 id="account-profile-title">Mis datos</h2>
            <dl class="customer-profile">
                <div><dt>Nombre</dt><dd>{{ auth()->user()->name }}</dd></div>
                <div><dt>Correo electrónico</dt><dd>{{ auth()->user()->email }}</dd></div>
            </dl>
            @if(session('cart'))
                <a class="text-link" href="{{ route('cart') }}">Volver a mi carrito <x-icon size="15" /></a>
            @endif
            <form method="post" action="{{ route('customer.logout') }}">
                @csrf
                <button class="text-link" type="submit">Cerrar sesión</button>
            </form>
        </aside>

        <section class="panel account-orders" aria-labelledby="account-orders-title">
            <div class="account-section-heading">
                <h2 id="account-orders-title">Mis pedidos</h2>
                @if($orders->isNotEmpty())
                    <a class="text-link" href="{{ route('catalog') }}">Ir a la tienda <x-icon size="15" /></a>
                @endif
            </div>

            @if($orders->isEmpty())
                <div class="account-empty">
                    <x-icon name="bag" size="26" />
                    <p>Todavía no hay pedidos en tu cuenta.</p>
                    <a class="button button-dark" href="{{ route('catalog') }}">Explorar la tienda <x-icon size="16" /></a>
                </div>
            @else
                <ul class="account-order-list">
                    @foreach($orders as $order)
                        <li class="account-order">
                            <div class="account-order-main">
                                <div>
                                    <h3>Pedido {{ $order->order_number ?? $order->reference }}</h3>
                                    <time datetime="{{ $order->received_at->toIso8601String() }}">
                                        {{ $order->received_at->copy()->tz('America/Lima')->format('d/m/Y · H:i') }}
                                    </time>
                                </div>
                                <strong>{{ \App\Services\Shop::money($order->total_cents) }}</strong>
                            </div>
                            <div class="account-order-actions">
                                <a class="text-link" href="{{ route('order.status', ['referencia' => $order->reference]) }}">Consultar estado</a>
                                @if($order->driver === 'core')
                                    <a class="text-link" href="{{ route('order.document', $order->reference) }}">Ver comprobante <x-icon size="15" /></a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
                @if($orders->hasPages())
                    <div class="account-pagination">{{ $orders->links() }}</div>
                @endif
            @endif
        </section>
    </div>
</section>
@endsection
