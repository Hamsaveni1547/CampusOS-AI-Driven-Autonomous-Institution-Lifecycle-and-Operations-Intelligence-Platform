@php
    $t = $d['totals'];
    $pct = fn (int $n, int $of) => $of > 0 ? (int) round($n * 100 / $of) : 0;
    $maxMonth = max(1, collect($d['trend'])->max('total'));
    $maxTopic = max(1, collect($d['topics'])->max('mentions'));
    $languages = ['en' => __('English'), 'kn' => __('Kannada'), 'mixed' => __('Mixed'), 'other' => __('Other')];
@endphp
<div>
    <x-ui.page-header :title="__('Feedback mood')" :description="__('AI reads written feedback comments and complaints and tags their mood and topics. Names are never sent, and teachers appear only above the anonymity minimum.')">
        <x-slot:actions>
            @if ($d['pending'] > 0)
                <x-ai.button size="md" wire:click="analyse" loading="analyse">{{ __('Analyse :n new', ['n' => $d['pending']]) }}</x-ai.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap gap-3">
        <div class="w-40"><x-ui.select wire:model.live="months" :options="[3 => __('Last 3 months'), 6 => __('Last 6 months'), 12 => __('Last 12 months')]" /></div>
        <div class="w-64"><x-ui.select wire:model.live="department" :options="$departments" :placeholder="__('All departments')" /></div>
    </div>

    @if ($t['total'] === 0)
        <x-ui.empty-state icon="smile" :title="__('Nothing analysed yet')" :description="$d['pending'] > 0 ? __(':n comments are waiting. Click “Analyse” or wait for tonight’s run.', ['n' => $d['pending']]) : __('Written comments from surveys and complaints will appear here.')" />
    @else
        <div class="mb-6 grid gap-4 sm:grid-cols-4">
            <x-ui.stat :label="__('Comments analysed')" :value="$t['total']" icon="message-square-text" />
            <x-ui.stat :label="__('Positive')" :value="$pct($t['positive'], $t['total']).'%'" icon="smile" tone="success" />
            <x-ui.stat :label="__('Negative')" :value="$pct($t['negative'], $t['total']).'%'" icon="frown" :tone="$pct($t['negative'], $t['total']) >= 40 ? 'danger' : 'warning'" />
            <x-ui.stat :label="__('In Kannada or mixed')" :value="($d['languages']['kn'] ?? 0) + ($d['languages']['mixed'] ?? 0)" icon="languages" />
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <x-ui.card class="lg:col-span-2" :title="__('Mood by month')">
                <div class="flex h-48 items-end gap-3" role="img" aria-label="{{ __('Mood by month') }}">
                    @foreach ($d['trend'] as $m)
                        <div wire:key="m-{{ $m['month'] }}" class="flex flex-1 flex-col items-center gap-1">
                            <div class="flex w-full max-w-12 flex-1 flex-col justify-end overflow-hidden rounded-t" title="{{ __(':p positive, :u neutral, :n negative', ['p' => $m['positive'], 'u' => $m['neutral'], 'n' => $m['negative']]) }}">
                                <div class="bg-rose-500" style="height: {{ $m['negative'] * 100 / $maxMonth }}%"></div>
                                <div class="bg-slate-400" style="height: {{ $m['neutral'] * 100 / $maxMonth }}%"></div>
                                <div class="bg-emerald-500" style="height: {{ $m['positive'] * 100 / $maxMonth }}%"></div>
                            </div>
                            <span class="text-[10px] text-ink-subtle">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $m['month'])->format('M') }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="mt-3 flex gap-4 text-xs text-ink-muted">
                    <span><span class="mr-1 inline-block size-2 rounded-full bg-emerald-500"></span>{{ __('Positive') }}</span>
                    <span><span class="mr-1 inline-block size-2 rounded-full bg-slate-400"></span>{{ __('Neutral') }}</span>
                    <span><span class="mr-1 inline-block size-2 rounded-full bg-rose-500"></span>{{ __('Negative') }}</span>
                </div>
            </x-ui.card>

            <x-ui.card :title="__('Top topics')" :description="__('Red share = negative mentions')">
                <ul class="space-y-2.5">
                    @foreach ($d['topics'] as $topic)
                        <li wire:key="t-{{ $topic['topic'] }}">
                            <div class="mb-1 flex justify-between text-sm"><span class="text-ink">{{ ucfirst($topic['topic']) }}</span><span class="text-ink-muted">{{ $topic['mentions'] }}</span></div>
                            <div class="flex h-2 overflow-hidden rounded-full bg-surface-muted" style="width: {{ max(8, $topic['mentions'] * 100 / $maxTopic) }}%">
                                <span class="bg-emerald-500" style="width: {{ $pct($topic['positive'], $topic['mentions']) }}%"></span>
                                <span class="bg-slate-400" style="width: {{ 100 - $pct($topic['positive'], $topic['mentions']) - $pct($topic['negative'], $topic['mentions']) }}%"></span>
                                <span class="bg-rose-500" style="width: {{ $pct($topic['negative'], $topic['mentions']) }}%"></span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            @foreach ([
                'departments' => [__('By department'), 'name', __('No comments linked to a department yet.')],
                'complaints' => [__('Complaints by category'), 'category', __('No complaints analysed yet.')],
                'teachers' => [__('Teachers'), 'name', __('Teachers appear once they have :n or more comments.', ['n' => $d['teacher_minimum']])],
            ] as $key => [$title, $nameKey, $empty])
                <x-ui.card wire:key="card-{{ $key }}" :title="$title" :padding="false">
                    @forelse ($d[$key] as $row)
                        <div wire:key="{{ $key }}-{{ $loop->index }}" class="border-b border-line px-5 py-2.5 last:border-0">
                            <div class="mb-1 flex justify-between text-sm"><span class="truncate text-ink">{{ $row[$nameKey] }}</span><span class="text-ink-muted">{{ $row['total'] }}</span></div>
                            <div class="flex h-2 overflow-hidden rounded-full bg-surface-muted" role="img" aria-label="{{ __(':p% positive, :n% negative', ['p' => $pct($row['positive'], $row['total']), 'n' => $pct($row['negative'], $row['total'])]) }}">
                                <span class="bg-emerald-500" style="width: {{ $pct($row['positive'], $row['total']) }}%"></span>
                                <span class="bg-slate-400" style="width: {{ $pct($row['neutral'], $row['total']) }}%"></span>
                                <span class="bg-rose-500" style="width: {{ $pct($row['negative'], $row['total']) }}%"></span>
                            </div>
                        </div>
                    @empty
                        <p class="px-5 py-3 text-sm text-ink-muted">{{ $empty }}</p>
                    @endforelse
                </x-ui.card>
            @endforeach
        </div>
    @endif
</div>
