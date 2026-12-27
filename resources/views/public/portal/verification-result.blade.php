@if ($result)
    <div @class(['pt-result', 'pt-result-bad' => ! $result['ok']]) role="status">
        <h3>{{ $result['title'] }}</h3>
        @if ($result['text'])<p>{{ $result['text'] }}</p>@endif
        @if ($result['rows'] !== [])
            <dl>
                @foreach ($result['rows'] as $label => $value)
                    <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                @endforeach
            </dl>
        @endif
    </div>
@endif
