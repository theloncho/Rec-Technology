<div class="services-grid">
@foreach([['code', '01', 'Desarrollo de software', 'software_description'], ['chat', '02', 'Consultoría informática', 'consulting_description'], ['bag', '03', 'Productos tecnológicos', 'products_description']] as [$icon, $number, $title, $key])
<article class="service-card"><div class="service-card-top"><x-icon :name="$icon" size="30" /><span>{{ $number }}</span></div><h3>{{ $title }}</h3><p>{{ $site[$key] }}</p><a class="round-link" href="{{ route($icon === 'bag' ? 'catalog' : 'contact') }}" aria-label="{{ $icon === 'bag' ? 'Explorar productos' : 'Consultar sobre '.$title }}"><x-icon /></a></article>
@endforeach
</div>
