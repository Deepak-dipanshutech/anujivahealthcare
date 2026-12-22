@props(['rating', 'count' => null])
<span class="stars" role="img" aria-label="Rated {{ number_format($rating, 1) }} out of 5">
    <span class="stars-bg">★★★★★<span class="stars-fill" style="width: {{ $rating / 5 * 100 }}%">★★★★★</span></span>
    @if($count !== null)<small>{{ $count }} {{ Str::plural('review', $count) }}</small>@endif
</span>
