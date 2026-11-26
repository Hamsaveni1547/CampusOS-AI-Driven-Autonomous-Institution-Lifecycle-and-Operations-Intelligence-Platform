<?php

namespace Tests\Feature\Ui;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Design-system rules checked across every screen, so new pages follow them too.
 */
class UiConventionsTest extends TestCase
{
    /** Screens whose header buttons are mutually exclusive stages (only 2–3 show at once). */
    private const STAGED_HEADERS = ['exams/cycle-show', 'academics/curricula/show', 'admissions/applications/show', 'question-bank/paper-show'];

    public function test_page_headers_keep_to_three_or_four_actions_and_use_more_for_the_rest(): void
    {
        $crowded = [];

        foreach ($this->screens() as $name => $blade) {
            if (in_array($name, self::STAGED_HEADERS, true) || ! preg_match('/<x-ui\.page-header.*?<\/x-ui\.page-header>/s', $blade, $header)) {
                continue;
            }

            if (preg_match('/<x-slot:actions>(.*?)<\/x-slot:actions>/s', $header[0], $actions) && preg_match_all('/<x-(ui|ai)\.button\b/', $actions[1]) > 4) {
                $crowded[] = $name;
            }
        }

        $this->assertSame([], $crowded, 'Move extra header actions into <x-slot:more>.');
    }

    public function test_ai_output_uses_the_shared_ai_result_card(): void
    {
        $handRolled = collect($this->screens())
            ->filter(fn (string $blade, string $name) => $name !== 'announcements/compose' && preg_match('/border-violet-200 bg-violet-50(?!0)/', $blade) === 1)
            ->keys()->all();

        $this->assertSame([], $handRolled, 'Show AI output with <x-ai.result> (the announcement writer is an input panel, not output).');
    }

    public function test_tables_have_an_empty_state_and_loops_are_keyed(): void
    {
        $noEmpty = [];
        $noKey = [];

        foreach ($this->screens() as $name => $blade) {
            preg_match_all('/<x-ui\.table\b.*?<\/x-ui\.table>/s', $blade, $tables);
            foreach ($tables[0] as $table) {
                if (! str_contains($table, 'emptyState')) {
                    $noEmpty[] = $name;
                }
            }

            preg_match_all('/@foreach\s*\([^\n]*\)\s*\n\s*<([a-z][a-z0-9.\-:]*)([^>]*)>/', $blade, $loops, PREG_SET_ORDER);
            foreach ($loops as [, $tag, $attributes]) {
                if (! in_array($tag, ['option', 'th', 'td'], true) && ! str_contains($attributes, 'wire:key')) {
                    $noKey[] = $name.' <'.$tag.'>';
                }
            }
        }

        $this->assertSame([], array_values(array_unique($noEmpty)), 'Give every table an <x-slot:emptyState>.');
        $this->assertSame([], $noKey, 'Give the first element in every loop a wire:key.');
    }

    /**
     * In an Alpine method run from an event, `$el` is the element that fired it, not the component. Looking up
     * children under `this.$el` broke "Choose a file" and the verification-code boxes.
     */
    public function test_alpine_components_find_children_from_their_root_not_the_event_element(): void
    {
        $offenders = collect(File::allFiles(resource_path('js')))
            ->filter(fn ($file) => preg_match('/this\.\$el\.querySelector/', $file->getContents()) === 1)
            ->map(fn ($file) => $file->getFilename())->values()->all();

        $this->assertSame([], $offenders, 'Save the component element in init() and query from it.');
    }

    /**
     * Blade cannot compile a component tag with a directive (@if…@endif) inside its attributes: the raw <x-…> tag
     * reaches the browser as an unknown element and swallows what follows (the broken "Draft with AI" button).
     */
    public function test_every_view_compiles_its_components(): void
    {
        $compiler = app('blade.compiler');
        $raw = collect($this->views())
            ->map(fn (string $blade) => preg_match('/<x-[a-z][^\s>]*/', $compiler->compileString($blade), $m) === 1 ? $m[0] : null)
            ->filter()->all();

        $this->assertSame([], $raw, 'Move @if/@endif out of component tags: use :attr="…" bindings or two separate tags.');
    }

    /**
     * Form controls share one look: <x-ui.input>/<x-ui.select>, or the .cos-control class (.cos-control-sm in tables).
     */
    public function test_form_controls_use_the_shared_control_style(): void
    {
        $offenders = collect($this->views())
            ->map(fn (string $blade) => preg_replace('/\{\{--.*?--\}\}/s', '', $blade) ?? $blade)
            ->filter(fn (string $blade) => preg_match_all('/<(select|input type="(?:text|number|time|date|email|search)")\b[^>]*>/', $blade, $m) > 0
                && collect($m[0])->contains(fn (string $tag) => ! str_contains($tag, 'cos-control') && ! str_contains($tag, 'sr-only') && ! str_contains($tag, '$attributes')))
            ->keys()->values()->all();

        $this->assertSame([], $offenders, 'Use <x-ui.input>/<x-ui.select> or class="cos-control cos-control-sm".');
    }

    /**
     * AI actions use <x-ai.button> (the "ai" button variant), not hand-written violet buttons.
     */
    public function test_ai_buttons_use_the_shared_variant(): void
    {
        $offenders = collect($this->views())
            ->filter(fn (string $blade, string $name) => $name !== 'components/ui/button' && preg_match('/<button[^>]*border-violet-300/', $blade) === 1)
            ->keys()->values()->all();

        $this->assertSame([], $offenders, 'Use <x-ai.button>.');
    }

    public function test_every_status_used_by_status_badges_has_a_colour(): void
    {
        $tones = (array) config('ui.status_tones');

        foreach (['draft', 'submitted', 'approved', 'rejected', 'published', 'sealed', 'open', 'in_progress', 'resolved', 'overdue', 'high', 'medium', 'needs_work', 'finalised', 'invited'] as $status) {
            $this->assertArrayHasKey($status, $tones, "No colour for status \"{$status}\" in config/ui.php");
        }
    }

    public function test_no_component_action_is_shadowed_by_a_livewire_browser_helper(): void
    {
        // In the browser, $wire.upload / $wire.commit / … are Livewire's own helpers, so wire:submit="upload" never
        // reaches the component's upload() method: the form just waits. Names are read from Livewire's script.
        preg_match('/var aliases = \{(.*?)\};/s', File::get(base_path('vendor/livewire/livewire/dist/livewire.esm.js')), $block);
        preg_match_all('/"(\w+)":/', $block[1] ?? '', $names);
        $this->assertContains('upload', $names[1], 'the alias list was found');

        $shadowed = collect(File::allFiles(app_path('Livewire')))
            ->map(fn ($file) => 'App\\Livewire\\'.str_replace(['/', '.php'], ['\\', ''], str_replace('\\', '/', $file->getRelativePathname())))
            ->filter(fn (string $class) => class_exists($class))
            ->flatMap(fn (string $class) => collect((new \ReflectionClass($class))->getMethods(\ReflectionMethod::IS_PUBLIC))
                ->filter(fn (\ReflectionMethod $m) => $m->class === $class && in_array($m->name, $names[1], true))
                ->map(fn (\ReflectionMethod $m) => $class.'::'.$m->name))
            ->values()->all();

        $this->assertSame([], $shadowed, 'Rename these actions: the browser calls Livewire\'s helper of the same name instead.');
    }

    public function test_screens_with_several_forms_show_each_error_only_in_its_own_form(): void
    {
        $pageWide = collect($this->screens())
            ->filter(fn (string $blade) => substr_count($blade, 'errorFrom(') + substr_count($blade, '@if ($formError)') > 1 && str_contains($blade, '@if ($formError)'))
            ->keys()->all();

        $this->assertSame([], $pageWide, 'Use @if ($this->errorFrom(\'action\')) instead of @if ($formError) on screens with more than one form.');
    }

    /**
     * @return array<string, string> "folder/name" => blade source
     */
    private function screens(): array
    {
        $root = resource_path('views/livewire');

        return collect(File::allFiles($root))
            ->filter(fn ($file) => str_ends_with($file->getFilename(), '.blade.php'))
            ->mapWithKeys(fn ($file) => [str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1, -strlen('.blade.php'))) => $file->getContents()])
            ->all();
    }

    /**
     * Every Blade view, shared components included.
     *
     * @return array<string, string> "folder/name" => blade source
     */
    private function views(): array
    {
        $root = resource_path('views');

        return collect(File::allFiles($root))
            ->filter(fn ($file) => str_ends_with($file->getFilename(), '.blade.php'))
            ->mapWithKeys(fn ($file) => [str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1, -strlen('.blade.php'))) => $file->getContents()])
            ->all();
    }
}
