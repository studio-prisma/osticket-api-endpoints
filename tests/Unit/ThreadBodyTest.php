<?php

declare(strict_types=1);

use ApiEndpoints\Services\ThreadBody;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../lib/Services/ThreadBody.php';

/**
 * osTicket turns a plain string into an HTML body, which joins the lines of
 * a text. Every format therefore needs a body object of its own type.
 */
#[CoversClass(ThreadBody::class)]
class ThreadBodyTest extends TestCase
{
    private const SOURCE = "# Title\n\n- one\n- a < b & c\n";

    #[Test]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function buildsTheBodyOfTheFormat(): void
    {
        // Without the Markdown Support plugin, Markdown is kept as text
        $expected = [
            'text' => TextThreadEntryBody::class,
            'html' => HtmlThreadEntryBody::class,
            'markdown' => TextThreadEntryBody::class,
        ];
        foreach ($expected as $format => $class) {
            $body = ThreadBody::create(self::SOURCE, $format);

            $this->assertInstanceOf($class, $body, $format);
            $this->assertSame(self::SOURCE, $body->body, $format);
        }
    }

    #[Test]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function markdownIsStoredAsItsSource(): void
    {
        // Like the plugin's class, which returns the rendered HTML
        eval('class MarkdownThreadEntryBody extends ThreadEntryBody {
            public function __construct($body, $options = []) { parent::__construct($body, "markdown"); }
            public function getClean() { return "<h1>rendered</h1>"; }
        }');

        $body = ThreadBody::create(self::SOURCE, 'markdown');

        $this->assertInstanceOf('MarkdownThreadEntryBody', $body);
        $this->assertSame('markdown', $body->type);
        $this->assertSame(trim(self::SOURCE), $body->getClean());
    }
}
