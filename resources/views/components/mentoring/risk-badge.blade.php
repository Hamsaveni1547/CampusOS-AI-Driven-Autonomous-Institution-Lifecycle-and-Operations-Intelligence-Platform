{{--
    <x-mentoring.risk-badge :risk="$student['risk']" /> — risk level with score and change since the last run.
--}}
@props(['risk' => null])
@if ($risk)
    @php([$tone, $label] = ['high' => ['danger', __('High')], 'medium' => ['warning', __('Medium')], 'low' => ['info', __('Low')], 'none' => ['success', __('None')]][$risk['level']] ?? ['neutral', $risk['level']])
    <span {{ $attributes->class(['inline-flex items-center gap-1.5 whitespace-nowrap']) }}>
        <x-ui.badge size="sm" :tone="$tone">{{ $label }} · {{ $risk['score'] }}</x-ui.badge>
        @if (($risk['trend'] ?? 0) > 0)<span class="text-xs text-danger" title="{{ __('Up since last check') }}">▲{{ $risk['trend'] }}</span>@elseif (($risk['trend'] ?? 0) < 0)<span class="text-xs text-success" title="{{ __('Down since last check') }}">▼{{ abs($risk['trend']) }}</span>@endif
    </span>
@else
    <span class="text-xs text-ink-subtle">—</span>
@endif
