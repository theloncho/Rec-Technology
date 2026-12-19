@extends('layouts.app')
@section('title', 'Nosotros')
@section('content')
<section class="shell section about-grid"><div class="about-visual"><span class="eyebrow">DESDE CHICLAYO</span><div class="about-monogram">rec<span>↗</span></div><p>Ideas que se convierten en soluciones.</p></div><div class="about-copy"><span class="eyebrow">REC TECHNOLOGY S.A.C.</span><h1>Acercamos la tecnología a tu proyecto.</h1><p class="body-large">{{ $site['about_text'] }}</p><div class="about-detail"><x-icon name="pin" /><span>{{ $site['contact_address'] }}</span></div><a class="button button-dark" href="{{ route('contact') }}">Conoce cómo podemos ayudarte <x-icon /></a></div></section>
@endsection
