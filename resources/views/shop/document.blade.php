@extends('layouts.app')
@section('title', 'Comprobante electrónico')
@section('content')
<section class="shell section sale-document">
    <a class="back-link" href="{{ $backToAccount ? route('customer.account') : route('order.receipt', $reference) }}">
        <x-icon name="arrow-left" size="16" /> {{ $backToAccount ? 'Volver a mis pedidos' : 'Volver a mi pedido' }}
    </a>

    @if($document)
        @php($sale = $document['sale'])
        <article class="sale-document-sheet" aria-labelledby="document-title">
            <header class="sale-document-header">
                <div>
                    <p class="sale-document-issuer">REC TECHNOLOGY S.A.C.</p>
                    <h1 id="document-title">{{ $document['type'] }}</h1>
                    <p class="sale-document-number">{{ $document['number'] }}</p>
                </div>
                <dl class="sale-document-meta">
                    <div>
                        <dt>Fecha de emisión (hora de Perú)</dt>
                        <dd>{{ $document['issued'] }}</dd>
                    </div>
                    <div>
                        <dt>Estado del comprobante</dt>
                        <dd>{{ $document['status'] }}</dd>
                    </div>
                </dl>
            </header>

            @if($sale)
                <section class="sale-document-body" aria-labelledby="sale-detail">
                    <div class="sale-document-summary">
                        <h2 id="sale-detail">Detalle de la venta</h2>
                        <span>Venta {{ $sale['number'] }}</span>
                    </div>
                    @if($sale['buyer'])
                        <p class="sale-document-buyer">Cliente <strong>{{ $sale['buyer'] }}</strong></p>
                    @endif
                    <table class="sale-document-items" aria-labelledby="sale-detail">
                        <thead>
                            <tr>
                                <th scope="col">Producto</th>
                                <th scope="col">P. unitario</th>
                                <th scope="col">Importe</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($sale['items'] as $item)
                                <tr>
                                    <th scope="row">
                                        {{ $item['name'] }}
                                        <small>Cant. {{ $item['quantity'] }} <span aria-hidden="true">·</span> SKU {{ $item['sku'] }}</small>
                                    </th>
                                    <td>{{ \App\Services\Shop::money($item['price_cents']) }}</td>
                                    <td>{{ \App\Services\Shop::money($item['total_cents']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <dl class="sale-document-totals">
                        <div><dt>Subtotal base</dt><dd>{{ \App\Services\Shop::money($sale['subtotal_cents']) }}</dd></div>
                        <div><dt>Impuestos</dt><dd>{{ \App\Services\Shop::money($sale['tax_cents']) }}</dd></div>
                        <div class="sale-document-total"><dt>Total de la venta</dt><dd>{{ \App\Services\Shop::money($sale['total_cents']) }}</dd></div>
                    </dl>
                </section>
            @endif
            <p class="sale-document-reference">Referencia del pedido <span>{{ $reference }}</span></p>
        </article>
    @else
        <div class="receipt">
            <h1>Comprobante pendiente</h1>
            <p>Cuando se emita el comprobante de tu pedido, podrás consultarlo aquí.</p>
            <p class="muted">Referencia del pedido · {{ $reference }}</p>
        </div>
    @endif
</section>
@endsection
