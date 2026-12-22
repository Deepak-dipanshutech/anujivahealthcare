@if($videos->isNotEmpty())
    <section class="band"><div class="wrap">
        @include('partials.head')
        <div class="reels" data-row>
            @foreach($videos as $video)
                @if($id = $video->youtubeId())
                    <div class="reel">
                        <button type="button" class="reel-play" data-video="{{ $id }}" aria-label="Play {{ $video->title }}">
                            <img src="https://img.youtube.com/vi/{{ $id }}/hqdefault.jpg" alt="" loading="lazy">
                            <span><x-glyph name="play" /></span>
                        </button>
                        @if($video->product && $video->product->is_active)
                            <a class="reel-product" href="{{ $video->product->url() }}">
                                @if($video->product->image)<img src="{{ asset('uploads/'.$video->product->image) }}" alt="" loading="lazy">@endif
                                <span><b>{{ $video->product->name }}</b><small>{{ $video->product->priceRange() }}</small></span>
                            </a>
                            {{-- Copied into the popup by site.js when this video is opened. --}}
                            <template>@include('partials.video-product', ['product' => $video->product])</template>
                        @endif
                    </div>
                @endif
            @endforeach
        </div>
    </div></section>
    <dialog class="video-modal">
        <button type="button" class="icon-btn" aria-label="Close video"><x-glyph name="close" /></button>
        <div class="video-layout">
            <div class="video-frame"></div>
            <div class="video-product"></div>
        </div>
    </dialog>
@endif
