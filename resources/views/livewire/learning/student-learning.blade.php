@php($goal = collect($p['tracks'])->firstWhere('key', $p['goal']))
<div>
    <x-ui.page-header :title="$p['student']['name']" :description="$p['student']['register_no'].' · '.__('Learning pathway')" />

    <div class="mb-6 grid gap-4 sm:grid-cols-4">
        <x-ui.stat :label="__('Outcomes to work on')" :value="count($p['weak_outcomes'])" icon="target" :tone="count($p['weak_outcomes']) > 0 ? 'warning' : 'success'" />
        <x-ui.stat :label="__('CGPA')" :value="$p['past']['cgpa'] ?? '—'" icon="award" />
        <x-ui.stat :label="__('Career goal')" :value="$goal['label'] ?? __('Not chosen')" icon="briefcase" />
        <x-ui.stat :label="__('Goal fit')" :value="isset($goal['fit']) ? $goal['fit'].'/100' : '—'" icon="gauge" />
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        @foreach ($p['courses'] as $course)
            <x-ui.card wire:key="sc-{{ $course['id'] }}" :title="$course['code'].' · '.$course['title']" :description="__('Overall :o% · attendance :a%', ['o' => $course['overall'] ?? '—', 'a' => $course['attendance'] ?? '—'])">
                <x-learning.outcome-bars :outcomes="$course['outcomes']" />
            </x-ui.card>
        @endforeach
    </div>

    @if ($p['quizzes'])
        <x-ui.card class="mt-6" :title="__('Practice quizzes')" :padding="false">
            @foreach ($p['quizzes'] as $q)
                <div wire:key="sq-{{ $q['id'] }}" class="flex justify-between border-b border-line px-5 py-2.5 text-sm last:border-0"><span>{{ $q['course'] }} · {{ $q['co_code'] }}</span><span class="text-ink-muted">{{ $q['score'] }}/{{ $q['total'] }}</span></div>
            @endforeach
        </x-ui.card>
    @endif
</div>
