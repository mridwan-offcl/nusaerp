@props(['doc'])
<x-badge :tone="$doc->statusColor()" dot>{{ $doc->statusLabel() }}</x-badge>
