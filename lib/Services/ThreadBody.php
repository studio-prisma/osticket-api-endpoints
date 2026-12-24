<?php

/**
 * Thread Body
 *
 * Builds the osTicket thread entry body for a text in a given format.
 */

declare(strict_types=1);

namespace ApiEndpoints\Services;

use HtmlThreadEntryBody;
use MarkdownThreadEntryBody;
use TextThreadEntryBody;
use ThreadEntryBody;

final class ThreadBody
{
    /**
     * Body object for a text
     *
     * osTicket takes a plain string for HTML when rich text is enabled, and
     * its HTML clean-up joins lines and escapes characters. Text and
     * Markdown therefore always need a body object of their own type.
     *
     * Markdown without the Markdown Support plugin is kept as plain text,
     * so line breaks survive.
     *
     * @param string $format 'markdown', 'html' or 'text'
     */
    public static function create(string $text, string $format): ThreadEntryBody
    {
        if ($format === 'html') {
            return new HtmlThreadEntryBody($text);
        }
        if ($format === 'markdown' && class_exists('MarkdownThreadEntryBody')) {
            return self::markdown($text);
        }

        return new TextThreadEntryBody($text);
    }

    /**
     * Markdown body that is stored as its source
     *
     * osTicket stores what getClean() returns. The plugin's class returns
     * the rendered HTML there, but its entries hold the Markdown source,
     * which is rendered and sanitized each time it is displayed.
     */
    private static function markdown(string $text): ThreadEntryBody
    {
        return new class ($text) extends MarkdownThreadEntryBody {
            /** @return string The Markdown source */
            public function getClean()
            {
                return trim((string)$this->body);
            }
        };
    }
}
