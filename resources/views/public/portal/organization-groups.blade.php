@if ($groups !== [])
    <div class="{{ $level === 1 ? 'pt-org-groups' : 'pt-org-sub' }}">
        @foreach ($groups as $department => $members)
            <section>
                @if ($level === 1 && $department !== '')<h3>{{ $department }}</h3>@endif
                <ul>
                    @foreach ($members as $member)
                        <li>
                            <div class="pt-org-person">
                                @if ($member['photo_url'])<img src="{{ $member['photo_url'] }}" alt="" width="56" height="56" loading="lazy">@endif
                                <p><b>{{ $member['name'] }}</b><span>{{ $member['position'] }}</span></p>
                            </div>
                            @include('public.portal.organization-groups', ['groups' => $member['groups'], 'level' => $level + 1])
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
@endif
