@extends('layouts.app')

@section('title', ($page->meta_title ?: $page->title).' | '.$siteName)
@section('description', $page->meta_description ?: Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($page->body))), 160, ''))

@section('content')
<article class="wrap block reading rich">
    <h1>{{ $page->title }}</h1>
    {{-- A "Last Updated" first line is shown small and muted. --}}
    {!! preg_replace('/^\s*<p>(\s*Last Updated)/i', '<p class="updated">$1', $page->body) !!}
</article>
@endsection
