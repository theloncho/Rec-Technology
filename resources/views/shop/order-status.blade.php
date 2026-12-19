@extends('layouts.app')
@section('title', 'Estado de pedido')
@section('content')
<section class="shell section tracking-section">
    <div class="page-heading compact">
        <span class="eyebrow">SEGUIMIENTO DE TU SOLICITUD</span>
        <h1>Consulta el estado de tu pedido.</h1>
        <p>Escribe la referencia que recibiste al enviar tu solicitud.</p>
    </div>

    <div class="tracking-grid">
        <form class="panel checkout-form" action="{{ route('order.status') }}" method="get">
            <h2>Buscar pedido</h2>
            <div class="field">
                <label for="referencia">Referencia del pedido</label>
                <input id="referencia" name="referencia" value="{{ $reference ?: request('referencia') }}" placeholder="Referencia de confirmación" autocomplete="off" maxlength="80" required @if($errors->has('referencia')) aria-invalid="true" aria-describedby="reference-error" @endif>
                @error('referencia')<span class="field-error" id="reference-error">{{ $message }}</span>@enderror
            </div>
            <button class="button button-dark full" type="submit">Consultar estado <x-icon name="search" size="17" /></button>
            <p class="form-hint">Puedes consultar el estado con la referencia de tu pedido.</p>
            @if(config('commerce.driver') === 'demo')
                <p class="tracking-demo-note">Demostración local: solo se reconocen pedidos de ejemplo recibidos en esta instalación.</p>
            @endif
        </form>

        @if($order)
            <section class="tracking-result" aria-live="polite" aria-labelledby="tracking-title">
                <span class="eyebrow">ESTADO ACTUAL</span>
                <div class="tracking-state"><span class="tracking-dot" aria-hidden="true"></span><h2 id="tracking-title">{{ $order['label'] }}</h2></div>
                <p>Referencia <strong>{{ $order['reference'] }}</strong></p>
                <p class="tracking-time">{{ config('commerce.driver') === 'core' ? 'Pedido registrado el' : 'Actualizado el' }} {{ \Illuminate\Support\Carbon::parse($order['updated_at'])->format('d/m/Y, H:i') }}</p>
                @if(config('commerce.driver') === 'core' && session('receipts.'.$reference.'.operation_id') === $reference)
                    <a class="text-link" href="{{ route('order.document', $reference) }}">Ver comprobante electrónico</a>
                @endif
                @if($order['demo'])
                    <p class="alert alert-warning">Este estado corresponde al receptor local de demostración. La consulta al sistema comercial compartido aún requiere el servicio acordado.</p>
                @endif
            </section>
        @elseif($notFound)
            <section class="tracking-result tracking-result-muted" aria-live="polite">
                <span class="eyebrow">SIN RESULTADOS</span>
                <h2>No encontramos esa referencia.</h2>
                <p>Revisa el código e inténtalo nuevamente.</p>
            </section>
        @elseif($unavailable)
            <section class="tracking-result tracking-result-muted" aria-live="polite">
                <span class="eyebrow">CONSULTA NO DISPONIBLE</span>
                <h2>No pudimos consultar el pedido.</h2>
                <p>El servicio de gestión no respondió. Conserva tu referencia y vuelve a intentarlo más tarde.</p>
            </section>
        @else
            <aside class="tracking-result tracking-result-muted">
                <span class="eyebrow">¿DÓNDE ENCUENTRO LA REFERENCIA?</span>
                <h2>Está en la confirmación del pedido.</h2>
                <p>La referencia identifica tu solicitud y permite consultar su avance sin mostrar otros datos personales.</p>
            </aside>
        @endif
    </div>
</section>
@endsection
