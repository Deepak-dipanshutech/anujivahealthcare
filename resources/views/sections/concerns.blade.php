<section class="band"><div class="wrap">
    @include('partials.head')
    <ul class="concerns" data-row>
        @foreach($categories as $c)
            <li><a href="{{ route('category', $c->slug) }}">
                <span class="circle">@if($img = $c->image ?: $c->products->first()?->image)<img src="{{ asset('uploads/'.$img) }}" alt="" loading="lazy">@else<x-glyph name="leaf" :size="34" />@endif</span>
                {{ $c->name }}
            </a></li>
        @endforeach
    </ul>
</div></section>
