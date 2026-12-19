@extends('layouts.app')
@section('title', 'Pedido recibido')
@section('content')
<section class="shell section"><div class="receipt"><div class="receipt-check"><x-icon name="check" size="36" /></div><span class="eyebrow">SOLICITUD REGISTRADA</span><h1>Tu pedido fue recibido.</h1><p>Conserva esta referencia para consultar su estado.</p><div class="reference">{{ $receipt['reference'] }}</div>@if(config('commerce.driver') === 'demo')<p class="alert alert-warning">Pedido de demostración recibido localmente. No se ha enviado al sistema real de la empresa.</p>@endif
@if($receipt['total_changed'] ?? false)<p class="alert alert-warning">El sistema comercial confirmó un total distinto al resumen revisado. Conserva la referencia para solicitar una revisión.</p>@endif
<div class="receipt-details">@foreach($receipt['lines'] as $line)<div class="summary-row"><span>{{ $line['quantity'] }} × {{ $line['name'] }}</span><strong>{{ \App\Services\Shop::money($line['subtotal_cents']) }}</strong></div>@endforeach<div class="summary-total"><span>{{ ($receipt['total_changed'] ?? false) ? 'Total confirmado por el sistema comercial' : 'Total del pedido' }}</span><strong>{{ \App\Services\Shop::money($receipt['total_cents']) }}</strong></div></div><p class="muted">Contacto de la solicitud: {{ $receipt['customer']['name'] }}</p><a class="button button-dark" href="{{ route('order.status', ['referencia' => $receipt['reference']]) }}">Consultar estado de este pedido</a>
@if(config('commerce.driver') === 'core')
    <a class="text-link" href="{{ route('order.document', $receipt['reference']) }}">Ver comprobante electrónico</a>
@endif
<a class="text-link" href="{{ route('catalog') }}">Volver a la tienda <x-icon /></a></div></section>
@endsection
