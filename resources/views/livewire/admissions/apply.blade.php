<div>
    @if ($intake === null)
        <div class="mb-6">
            <h1 class="text-xl font-semibold tracking-tight text-ink">{{ __('Apply for admission') }}</h1>
            <p class="mt-1.5 text-sm text-ink-muted">{{ __('Choose the college you want to apply to. Your application goes only to that college.') }}</p>
        </div>
        @if ($notFound)
            <x-ui.alert tone="warning" class="mb-5">{{ __('No college found with the code “:code”.', ['code' => strtoupper($institution)]) }}</x-ui.alert>
        @endif

        @if ($colleges)
            <div class="mb-6 grid gap-3 sm:grid-cols-2" data-college-list>
                @foreach ($colleges as $college)
                    <div wire:key="college-{{ $college['code'] }}" class="flex flex-col rounded-xl border border-line p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h2 class="font-medium text-ink">{{ $college['name'] }}</h2>
                                <p class="text-xs text-ink-muted">{{ $college['code'] }}@if ($college['city']) · {{ $college['city'] }}@endif</p>
                            </div>
                            @if ($college['is_open'])
                                <x-ui.badge tone="success">{{ __('Open') }}</x-ui.badge>
                            @else
                                <x-ui.badge>{{ __('Closed') }}</x-ui.badge>
                            @endif
                        </div>
                        @if ($college['is_open'])
                            <p class="mt-2 text-xs text-ink-muted">{{ implode(', ', $college['programmes']) }}</p>
                            <p class="mt-1 text-xs text-ink-subtle">{{ __('Apply by :date', ['date' => \App\Support\Format::date($college['closes_on'])]) }}</p>
                        @else
                            <p class="mt-2 text-xs text-ink-muted">{{ __('Admissions are closed right now.') }}</p>
                        @endif
                        <div class="mt-auto pt-3">
                            <x-ui.button size="sm" :variant="$college['is_open'] ? 'primary' : 'secondary'" :href="route('apply', strtolower($college['code']))">{{ __('Choose this college') }}</x-ui.button>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="mb-2 text-xs text-ink-subtle">{{ __('Or enter the college code from the admission notice:') }}</p>
        @endif

        <form wire:submit="find" class="flex gap-3" novalidate>
            <div class="flex-1"><x-ui.input :label="__('College code')" wire:model="code" placeholder="BIT" required /></div>
            <x-ui.button type="submit" class="mt-6" loading="find">{{ __('Continue') }}</x-ui.button>
        </form>
    @else
        <div class="mb-6">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-medium uppercase tracking-wide text-ink-subtle">{{ __('Admissions') }}</p>
                <a href="{{ route('apply') }}" class="text-xs font-medium text-primary-ink hover:underline">{{ __('Choose another college') }}</a>
            </div>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink">{{ $intake['institution']['name'] }}</h1>
            <p class="mt-1.5 text-sm text-ink-muted">{{ __('Create a candidate account, fill the application and upload your documents. You can track every step, accept your offer and pay the admission fee online.') }}</p>
        </div>

        <ol class="mb-6 grid gap-2 text-xs text-ink-muted sm:grid-cols-4">
            @foreach ([__('Create account'), __('Apply & upload documents'), __('Verification & offer'), __('Pay fee → student login')] as $i => $step)
                <li wire:key="step-{{ $i }}" class="flex items-center gap-2 rounded-lg border border-line px-3 py-2"><span class="flex size-5 items-center justify-center rounded-full bg-primary/10 text-[11px] font-semibold text-primary">{{ $i + 1 }}</span>{{ $step }}</li>
            @endforeach
        </ol>

        @forelse ($intake['cycles'] as $cycle)
            <section wire:key="cycle-{{ $cycle['id'] }}" class="mb-5 rounded-xl border border-line p-4">
                <div class="mb-3 flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h2 class="font-medium text-ink">{{ $cycle['name'] }}</h2>
                        <p class="text-xs text-ink-muted">{{ __('Apply by :date', ['date' => \App\Support\Format::date($cycle['closes_on'])]) }}@if ($cycle['application_fee'] > 0) · {{ __('Application fee ₹:fee', ['fee' => \App\Support\Format::number($cycle['application_fee'])]) }}@endif</p>
                    </div>
                    <x-ui.badge tone="success">{{ __('Open') }}</x-ui.badge>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="text-left text-xs text-ink-muted"><tr><th class="py-1.5 pr-3">{{ __('Programme') }}</th><th class="py-1.5 pr-3">{{ __('Quota') }}</th><th class="py-1.5 pr-3">{{ __('Seats left') }}</th><th class="py-1.5 pr-3">{{ __('Min. %') }}</th><th class="py-1.5">{{ __('Admission fee') }}</th></tr></thead>
                        <tbody>
                            @foreach ($cycle['seats'] as $seat)
                                <tr wire:key="seat-{{ $seat['id'] }}" class="border-t border-line">
                                    <td class="py-1.5 pr-3 text-ink">{{ $seat['programme']['name'] }}</td>
                                    <td class="py-1.5 pr-3 text-ink-muted">{{ \App\Support\Format::label($seat['quota']) }}</td>
                                    <td class="py-1.5 pr-3 {{ $seat['available'] > 0 ? 'text-ink' : 'text-danger' }}">{{ $seat['available'] > 0 ? $seat['available'] : __('Full') }}</td>
                                    <td class="py-1.5 pr-3 text-ink-muted">{{ $seat['min_percentage'] ? $seat['min_percentage'] + 0 : '—' }}</td>
                                    <td class="py-1.5 text-ink-muted">{{ $seat['admission_fee'] ? '₹'.\App\Support\Format::number($seat['admission_fee']) : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($cycle['required_documents'])
                    <p class="mt-3 text-xs text-ink-muted">{{ __('Keep ready:') }} {{ collect($cycle['required_documents'])->map(fn ($d) => \App\Support\Format::label($d))->implode(', ') }}</p>
                @endif
                @if ($cycle['instructions'])<p class="mt-1 text-xs text-ink-muted">{{ $cycle['instructions'] }}</p>@endif
            </section>
        @empty
            <x-ui.empty-state icon="calendar-x" :title="__('Admissions are closed right now')" :description="__('Please check again when the next admission notice is published.')" />
        @endforelse

        <div class="flex flex-wrap gap-3">
            @if ($intake['cycles'])
                <x-ui.button :href="route('register', strtolower($intake['institution']['code']))" icon="user-plus">{{ __('Create candidate account') }}</x-ui.button>
            @endif
            <x-ui.button variant="secondary" :href="route('login')">{{ __('I already have an account') }}</x-ui.button>
        </div>
    @endif
</div>
