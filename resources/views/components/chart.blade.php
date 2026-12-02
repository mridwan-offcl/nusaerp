@props(['config'])
<div {{ $attributes }} x-data="chartCard({{ \Illuminate\Support\Js::from($config) }})"><canvas x-ref="canvas"></canvas></div>
