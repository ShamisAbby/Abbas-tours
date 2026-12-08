{{-- Public pagination (German). Used via $paginator->links(). --}}
@if ($paginator->hasPages())
<nav class="pagination" aria-label="Seitennavigation">
  @unless ($paginator->onFirstPage())<a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Vorherige Seite">{!! icon('chevron-left') !!}</a>@endunless
  @foreach ($elements as $element)
    @if (is_string($element))<span>…</span>@endif
    @if (is_array($element))
      @foreach ($element as $page => $url)
        <a href="{{ $url }}"@if ($page === $paginator->currentPage()) aria-current="page" class="is-active"@endif>{{ $page }}</a>
      @endforeach
    @endif
  @endforeach
  @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Nächste Seite">{!! icon('chevron-right') !!}</a>@endif
</nav>
@endif
