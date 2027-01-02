@props([
    'steps' => [],
    'subtext' => null,
    'align' => 'left',
])

@php
    $alignClass = $align === 'center' ? 'row-stepper--center' : '';
    $furthestProgressedIdx = -1;
    foreach ($steps as $i => $s) {
        if (in_array($s['state'] ?? 'pending', ['done', 'active'], true)) {
            $furthestProgressedIdx = $i;
        }
    }
@endphp

<div {{ $attributes->merge(['class' => trim('row-stepper ' . $alignClass)]) }}>
    <div class="row-stepper-track" role="list">
        @foreach ($steps as $idx => $step)
            @php
                $state = $step['state'] ?? 'pending';
                if (!in_array($state, ['done', 'active', 'pending'], true)) {
                    $state = 'pending';
                }
                $icon = $step['icon'] ?? 'check';
                $label = $step['label'] ?? '';
                $shortLabel = $step['short_label'] ?? ($step['shortLabel'] ?? '');
                $tooltip = $step['tooltip'] ?? $label;
                $lineDone = $idx <= $furthestProgressedIdx;
            @endphp

            @if ($idx > 0)
                <span class="row-stepper-line {{ $lineDone ? 'is-done' : '' }}" aria-hidden="true"></span>
            @endif

            <div class="row-stepper-item is-{{ $state }}" role="listitem">
                <span class="row-stepper-node is-{{ $state }}"
                      tabindex="0"
                      data-stepper-tooltip="{{ $tooltip }}"
                      aria-label="{{ $tooltip }}">
                    @switch($icon)
                        @case('clipboard')
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                            @break
                        @case('mail')
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                            @break
                        @case('truck')
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 100-4 2 2 0 000 4zm10 0a2 2 0 100-4 2 2 0 000 4zM4 17h1m4 0h6m4 0h1m-1-4V6a1 1 0 00-1-1H4a1 1 0 00-1 1v7m14 0h3l2 3v1a1 1 0 01-1 1h-1m-17 0H3a1 1 0 01-1-1v-1l2-3h12"/>
                            </svg>
                            @break
                        @case('box')
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                            </svg>
                            @break
                        @case('undo')
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/>
                            </svg>
                            @break
                        @default
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                    @endswitch
                </span>
                @if ($shortLabel !== '')
                    <span class="row-stepper-micro">{{ $shortLabel }}</span>
                @endif
            </div>
        @endforeach
    </div>

    @if (!empty($subtext))
        <div class="row-stepper-subtext">{{ $subtext }}</div>
    @endif
</div>
