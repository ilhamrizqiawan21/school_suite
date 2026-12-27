<div class="pt-wrap pt-prose">
    @foreach ($article['paragraphs'] as $paragraph)<p>{!! nl2br(e($paragraph)) !!}</p>@endforeach
</div>
