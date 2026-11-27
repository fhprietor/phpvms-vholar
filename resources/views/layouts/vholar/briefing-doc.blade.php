@extends('app')

@section('title', $title)

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card vholar-card mb-3">
                <div class="card-body d-flex align-items-start gap-2 flex-wrap">
                    <div class="flex-grow-1">
                        <h2 class="mb-1" style="color: var(--vh-text);">
                            <i class="bi bi-airplane-engines me-2" style="color: var(--vh-info);"></i>
                            {{ $title }}
                        </h2>
                        <p class="mb-0 small" style="color: var(--vh-text-muted, #94A3B8);">{{ $note }}</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($links ?? [] as $l)
                            <a href="{{ $l['url'] }}" class="btn btn-sm btn-outline-secondary">{{ $l['label'] }}</a>
                        @endforeach
                        <a href="{{ route('vholar.briefing') }}" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Volver al briefing
                        </a>
                    </div>
                </div>
            </div>

            <div class="card vholar-card">
                <div class="card-body vh-md">
                    {!! $html !!}
                </div>
            </div>
        </div>
    </div>
@endsection

@section('css')
    <style>
        .vh-md { color: var(--vh-text); }
        .vh-md h1 { font-size: 1.6rem; margin: 0 0 1rem; color: var(--vh-text); }
        .vh-md h2 { font-size: 1.3rem; margin: 2rem 0 .75rem; padding-bottom: .35rem; border-bottom: 1px solid var(--vh-border, rgba(255,255,255,.12)); color: var(--vh-text); }
        .vh-md h3 { font-size: 1.05rem; margin: 1.5rem 0 .5rem; color: var(--vh-text); }
        .vh-md p, .vh-md li { color: var(--vh-text); }
        .vh-md small, .vh-md .small { color: var(--vh-text-muted, #94A3B8); }
        .vh-md a { color: var(--vh-info); }
        .vh-md code { color: var(--vh-warning, #FBBF24); background: rgba(255,255,255,.06); padding: .1rem .3rem; border-radius: 4px; }
        .vh-md pre { background: rgba(0,0,0,.25); padding: .75rem; border-radius: 6px; overflow-x: auto; }
        .vh-md pre code { background: transparent; padding: 0; }
        .vh-md blockquote { border-left: 3px solid var(--vh-info); padding: .5rem .9rem; margin: 1rem 0; background: var(--vh-info-soft, rgba(96,165,250,.10)); }
        .vh-md blockquote p { margin: 0; }
        .vh-md table { width: 100%; margin: 1rem 0; border-collapse: collapse; }
        .vh-md th, .vh-md td { border: 1px solid var(--vh-border, rgba(255,255,255,.12)); padding: .45rem .6rem; vertical-align: top; }
        .vh-md th { background: rgba(255,255,255,.04); color: var(--vh-text); }
        .vh-md hr { border-color: var(--vh-border, rgba(255,255,255,.12)); }
    </style>
@endsection
