<?php

namespace App\Support;

use Illuminate\Support\Str;
use League\CommonMark\Extension\Table\TableExtension;

/**
 * Markdown from the assistant and college documents as safe HTML: bold, lists, links and tables, with any HTML in
 * the text escaped and unsafe links removed.
 */
final class Markdown
{
    public static function safe(string $text): string
    {
        return Str::markdown($text, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 10,
        ], [new TableExtension]);
    }
}
