<section class="band"><div class="wrap">
    <div class="consult">
        <div>
            @if($section->eyebrow)<p class="eyebrow">{{ $section->eyebrow }}</p>@endif
            <h2>{{ $section->heading }}</h2>
            <p>{{ $section->subheading }}</p>
        </div>
        <a class="btn btn-light" href="{{ route('consultation') }}">Book free consultation</a>
    </div>
</div></section>
