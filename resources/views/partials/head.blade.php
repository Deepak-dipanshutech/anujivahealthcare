<div class="section-head">
    <div>
        @if($section->eyebrow)<p class="eyebrow">{{ $section->eyebrow }}</p>@endif
        @if($section->heading)<h2>{{ $section->heading }}</h2>@endif
    </div>
    @isset($link)<a href="{{ $link }}" class="view-all">View all <x-glyph name="arrow" :size="17" /></a>@endisset
</div>
