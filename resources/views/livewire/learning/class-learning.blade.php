<div>
    <x-ui.page-header :title="__('Class learning')" :description="$d['class']['course'].' · '.__('Section :s', ['s' => $d['class']['section']])" :back="route('assessment.class', $classId)" :back-label="__('Marks')" />

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card :title="__('Outcomes')" :description="__('Class average per course outcome; the line marks the :t% target.', ['t' => $d['target']])">
            <ul class="space-y-3">
                @foreach ($d['outcomes'] as $o)
                    <li wire:key="cco-{{ $o['code'] }}">
                        <div class="mb-1 flex justify-between gap-2 text-sm">
                            <span class="min-w-0 text-ink"><span class="font-medium">{{ $o['code'] }}</span> <span class="text-ink-muted">{{ $o['description'] }}</span></span>
                            <span class="shrink-0 text-ink-muted">{{ $o['average'] !== null ? $o['average'].'%' : '—' }}</span>
                        </div>
                        <div class="relative h-2.5 rounded-full bg-surface-muted">
                            @if ($o['average'] !== null)<span @class(['absolute inset-y-0 left-0 rounded-full', 'bg-rose-500' => $o['average'] < $d['target'], 'bg-emerald-500' => $o['average'] >= $d['target']]) style="width: {{ min(100, $o['average']) }}%"></span>@endif
                            <span class="absolute -inset-y-1 w-0.5 bg-ink" style="left: {{ $d['target'] }}%"></span>
                        </div>
                        <p class="mt-0.5 text-xs text-ink-subtle">{{ __(':n of :t students below target', ['n' => $o['below_target'], 't' => $o['students']]) }}</p>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>

        <x-ui.card :title="__('Students who need help')" :padding="false">
            @forelse ($d['needs_help'] as $s)
                <a wire:key="nh-{{ $s['id'] }}" href="{{ route('learning.student', $s['id']) }}" class="flex items-center justify-between gap-3 border-b border-line px-5 py-2.5 text-sm last:border-0 hover:bg-surface-muted">
                    <span><span class="text-ink">{{ $s['name'] }}</span> <span class="font-mono text-xs text-ink-muted">{{ $s['register_no'] }}</span></span>
                    <span class="flex items-center gap-1.5">
                        @foreach ($s['weak'] as $code)<x-ui.badge wire:key="nh-{{ $s['id'] }}-{{ $code }}" size="sm" tone="danger">{{ $code }}</x-ui.badge>@endforeach
                        <span class="text-xs text-ink-muted">{{ $s['average'] }}%</span>
                    </span>
                </a>
            @empty
                <p class="px-5 py-3 text-sm text-ink-muted">{{ __('Everyone is at or above the target so far.') }}</p>
            @endforelse
        </x-ui.card>
    </div>
</div>
