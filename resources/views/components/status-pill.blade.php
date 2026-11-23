@props(['tone' => 'grey'])
<span {{ $attributes->class("pill pill-$tone") }}>{{ $slot }}</span>
