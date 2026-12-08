@props(['url' => null, 'initials', 'name', 'size' => 96])
<span {{ $attributes->class(['user-avatar', 'has-photo' => $url]) }} style="--avatar-size: {{ $size }}px" aria-label="{{ $name }}">
    <img @if ($url) src="{{ $url }}" @endif @unless($url) hidden @endunless alt="" aria-hidden="true" onerror="this.hidden=true;this.parentElement.classList.remove('has-photo');this.parentElement.classList.add('is-fallback')">
    <span class="user-avatar-initials" aria-hidden="true">{{ $initials }}</span>
</span>
