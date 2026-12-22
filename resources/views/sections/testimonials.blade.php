@if($testimonials->isNotEmpty())
    <section class="band"><div class="wrap">
        @include('partials.head')
        <div class="quotes">
            @foreach($testimonials as $t)
                <figure><x-stars :rating="$t->rating" /><blockquote>{{ $t->comment }}</blockquote><figcaption>{{ $t->name }}</figcaption></figure>
            @endforeach
        </div>
    </div></section>
@endif
