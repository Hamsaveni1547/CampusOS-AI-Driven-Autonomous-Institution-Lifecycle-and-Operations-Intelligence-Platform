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

    public function test_every_status_used_by_status_badges_has_a_colour(): void
    {
        $tones = (array) config('ui.status_tones');

        foreach (['draft', 'submitted', 'approved', 'rejected', 'published', 'sealed', 'open', 'in_progress', 'resolved', 'overdue', 'high', 'medium', 'needs_work', 'finalised', 'invited'] as $status) {
            $this->assertArrayHasKey($status, $tones, "No colour for status \"{$status}\" in config/ui.php");
        }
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
}
