@if($section->items)
    <section class="band why">
        <div class="wrap">
            <h2 class="center">{{ $section->heading }}</h2>
            <ul>@foreach($section->items as $item)<li><span><x-glyph :name="$item['icon'] ?? 'leaf'" :size="30" /></span>{{ $item['title'] }}</li>@endforeach</ul>
        </div>
    </section>
@endif
