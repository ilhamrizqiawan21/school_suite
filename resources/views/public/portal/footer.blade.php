<footer class="pt pt-footer" data-pt-footer>
    <div class="pt-wrap">
        <div class="pt-footer-columns">
            <div>
                <p class="pt-footer-heading">{{ $pt['name'] }}</p>
                @if ($pt['address'])<p>{{ $pt['address'] }}</p>@endif
            </div>
            @foreach ($pt['footer'] as $heading => $links)
                <nav aria-label="{{ $heading }}">
                    <p class="pt-footer-heading" aria-hidden="true">{{ $heading }}</p>
                    <ul>
                        @foreach ($links as $label => $href)
                            <li><a href="{{ $href }}">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endforeach
        </div>
        <p class="pt-footer-end">© {{ $pt['year'] }} {{ $pt['name'] }}</p>
    </div>
</footer>
