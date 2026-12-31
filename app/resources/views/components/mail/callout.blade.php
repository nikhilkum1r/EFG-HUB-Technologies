@props(['title', 'tone' => 'important'])
@php($colours = $tone === 'important' ? ['#f0fdfa', '#0f766e'] : ['#eef2f7', '#0b2545'])
<div style="margin:0 0 14px; padding:12px 16px; background-color:{{ $colours[0] }}; border-left:4px solid {{ $colours[1] }}; font-size:13px; line-height:1.6;">
    <div style="margin-bottom:4px; font-weight:700; color:#4b5563;">{{ $title }}</div>
    {{ $slot }}
</div>
