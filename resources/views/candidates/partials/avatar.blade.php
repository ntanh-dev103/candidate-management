@php
    $size = $size ?? 60;
    $avatarUrl = !empty($candidate->avatar_url) ? Storage::url($candidate->avatar_url) : null;
@endphp

@if ($avatarUrl)
    <img src="{{ $avatarUrl }}" alt="{{ $candidate->full_name }}" width="{{ $size }}" height="{{ $size }}"
        class="rounded-circle shadow-sm border" style="object-fit: cover;">
@else
    <div class="rounded-circle shadow-sm border d-inline-flex align-items-center justify-content-center text-white fw-bold"
        style="
            width: {{ $size }}px;
            height: {{ $size }}px;
            background: linear-gradient(135deg, {{ $candidate->avatar_fallback_color }}, #111827);
            letter-spacing: 0.5px;
            user-select: none;
        ">
        <span style="font-size: {{ max(14, (int) ($size / 3)) }}px; line-height: 1;">
            {{ $candidate->avatar_initials }}
        </span>
    </div>
@endif
