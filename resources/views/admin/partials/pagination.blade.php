@if ($paginator->hasPages())
<nav class="pagination" aria-label="Pages">
  @foreach ($elements as $element)
    @if (is_string($element))<span>…</span>@endif
    @if (is_array($element))
      @foreach ($element as $page => $url)<a href="{{ $url }}"@if ($page === $paginator->currentPage()) class="is-active"@endif>{{ $page }}</a>@endforeach
    @endif
  @endforeach
</nav>
@endif
