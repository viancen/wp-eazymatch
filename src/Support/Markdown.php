<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Support;

/** Zet regels die met een opsommingsteken beginnen om naar een `<ul>`, zoals `emol_markdown::parseLists` in 7.x. */
final class Markdown
{
    private const BULLETS = ['• ', "•\t", "•\u{00A0}", '- ', "-\t", '* ', "*\t", "\u{2022}"];

    public static function parseLists(string $text): string
    {
        $output = '';
        $inList = false;
        foreach (explode("\n", $text) as $line) {
            if (strlen($line) > 3) {
                $trimmed = trim($line);
                foreach (self::BULLETS as $bullet) {
                    if (str_starts_with($trimmed, $bullet)) {
                        if (! $inList) {
                            $inList = true;
                            $output .= '<ul>';
                        }
                        $output .= '<li>' . substr($trimmed, strlen($bullet)) . '</li>';
                        continue 2;
                    }
                }
            }
            if ($inList) {
                $inList = false;
                $output .= '</ul>' . $line;
            } else {
                $output .= $line . "\n";
            }
        }
        if ($inList) {
            $output .= '</ul>';
        }

        return trim($output, "\n");
    }
}
