@foreach ($pt['menu'] as $item)
    <li><a href="{{ $item['href'] }}" data-pt-match="{{ implode(' ', $item['match']) }}" @if (request()->is(...collect($item['match'])->flatMap(fn (string $path): array => $path === '/' ? ['/'] : [$path, $path.'/*'])->all())) aria-current="page" @endif>{{ $item['label'] }}</a></li>
@endforeach
