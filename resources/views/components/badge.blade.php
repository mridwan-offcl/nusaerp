@props(['tone' => 'slate', 'dot' => false])
<span {{ $attributes->class(["badge tone-{$tone}", 'badge-dot' => $dot]) }}>{{ $slot }}</span>
