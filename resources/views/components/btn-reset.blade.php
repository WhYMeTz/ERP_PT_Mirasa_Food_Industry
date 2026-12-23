@props([
    'href' => null,
    'label' => 'Reset',
    'title' => 'Reset Semua Filter',
    'autoHide' => false,
])

@php
    $baseClass = $autoHide ? 'btn-erp-reset is-reset-hidden' : 'btn-erp-reset';
@endphp

@if ($href)
    <a href="{{ $href }}"
       title="{{ $title }}"
       @if ($autoHide) data-auto-hide="true" @endif
       {{ $attributes->merge(['class' => $baseClass]) }}>
        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
        </svg>
        <span>{{ $label }}</span>
    </a>
@else
    <button type="button"
            title="{{ $title }}"
            @if ($autoHide) data-auto-hide="true" @endif
            {{ $attributes->merge(['class' => $baseClass]) }}>
        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
        </svg>
        <span>{{ $label }}</span>
    </button>
@endif
