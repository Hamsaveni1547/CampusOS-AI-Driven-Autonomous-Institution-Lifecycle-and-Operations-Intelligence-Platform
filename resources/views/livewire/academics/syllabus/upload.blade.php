<div>
    <x-ui.page-header :title="__('Upload syllabus')" :description="__('One PDF per semester, as printed by the college or university. Typed PDFs are read best.')" :back="route('syllabus.index')" :back-label="__('Syllabus')" />

    <form wire:submit="uploadSyllabus" class="grid gap-6 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2" :title="__('Which syllabus')">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.select :label="__('Programme')" wire:model="form.programme_id" :options="$programmes" :placeholder="__('Choose…')" required class="sm:col-span-2" />
                <x-ui.input :label="__('Scheme')" wire:model="form.regulation" required :hint="__('e.g. 2022 Scheme. Subjects are added to this scheme’s curriculum.')" />
                <x-ui.select :label="__('Semester')" wire:model="form.semester" :options="$semesters" :placeholder="__('Choose…')" required />
                <div class="sm:col-span-2"><x-ui.file-upload :label="__('Syllabus PDF')" wire:model="pdf" accept=".pdf" :max-kb="20480" /></div>
            </div>
            @if ($formError)<x-ui.alert class="mt-4" tone="danger">{{ $formError }}</x-ui.alert>@endif
        </x-ui.card>
        <div class="space-y-4">
            <x-ui.card :title="__('What happens next')">
                <ol class="list-decimal space-y-1.5 pl-5 text-sm text-ink-muted">
                    <li>{{ __('Each subject is read: code, credits, L:P:SDA, CIE / SEE, modules, experiments, textbooks, course outcomes and the CO–PO table.') }}</li>
                    <li>{{ __('You check and correct the subjects.') }}</li>
                    <li>{{ __('Saving updates the courses and adds them to the scheme’s curriculum (a new draft version if it is already approved).') }}</li>
                </ol>
            </x-ui.card>
            <x-ui.button type="submit" icon="upload" loading="uploadSyllabus" class="w-full">{{ __('Upload and read') }}</x-ui.button>
        </div>
    </form>
</div>
