<?php

declare(strict_types=1);

namespace Tests\Smoke;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Replies, tasks, the knowledge base, renaming a ticket and the URLs of the
 * 2.x endpoint scripts over HTTP against a real osTicket 1.18.
 *
 * Replies and task changes run as an agent; the agent is the admin the
 * setup created. No reply is emailed: every request sends "alert": false.
 */
#[CoversNothing]
final class AgentEndpointsSmokeTest extends SmokeTestCase
{
    private const AGENT = 'smokeadmin';
    private const SUPPORT = 1;
    private const SALES = 2;

    protected function setUp(): void
    {
        self::pluginAction('set-config', 'reply_agent', self::AGENT);
        self::pluginAction('set-config', 'task_agent', self::AGENT);
    }

    /**
     * @param array<string, mixed>|null $data
     */
    private static function call(string $method, string $path, ?array $data = null, ?string $key = null): Response
    {
        return self::request(
            $method,
            $path,
            $key ?? self::keyWithAllPermissions(),
            $data === null ? null : json_encode($data, JSON_THROW_ON_ERROR),
            $data === null ? [] : ['Content-Type' => 'application/json']
        );
    }

    /**
     * @param array<string, mixed>|null $data
     * @return array<mixed>
     */
    private static function ok(string $method, string $path, ?array $data = null, int $status = 200): array
    {
        $response = self::call($method, $path, $data);
        self::assertSame($status, $response->status, "$method $path: " . $response->body);

        return $response->json();
    }

    // ---------------------------------------------------------------
    // Reply
    // ---------------------------------------------------------------

    public static function replyUrls(): array
    {
        return ['current' => ['/tickets/%s/reply.json'], 'of 2.x' => ['/tickets-reply.php/%s.json']];
    }

    #[Test]
    #[DataProvider('replyUrls')]
    public function aReplyIsPostedAsTheConfiguredAgent(string $url): void
    {
        $number = self::createTicket(self::uniqueSubject('Reply'));

        $result = self::ok('POST', sprintf($url, $number), ['response' => 'Smoke reply text', 'alert' => false]);

        $this->assertSame($number, (string)$result['ticket']);
        $this->assertGreaterThan(0, $result['entryId']);
        $this->assertFalse($result['alerted']);
        $this->assertSame('Smoke Admin', $result['agent']);
        $ticket = self::ok('GET', "/tickets/{$number}.json");
        $this->assertStringContainsString('Smoke reply text', json_encode($ticket['thread'], JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function aReplyWithAnAlertThatIsNoBooleanIsRefused(): void
    {
        $number = self::createTicket(self::uniqueSubject('Reply alert'));

        // osTicket's own JSON parser would turn "false" into true and email the customer
        $response = self::call('POST', "/tickets/{$number}/reply.json", ['response' => 'Not sent', 'alert' => 'false']);

        self::assertJsonError(400, $response);
        $this->assertStringNotContainsString('Not sent', self::call('GET', "/tickets/{$number}.json")->body);
    }

    #[Test]
    public function repliesAndTaskChangesNeedAnAgent(): void
    {
        $number = self::createTicket(self::uniqueSubject('No agent'));
        self::pluginAction('set-config', 'reply_agent', '');
        self::pluginAction('set-config', 'task_agent', '');

        self::assertJsonError(403, self::call('POST', "/tickets/{$number}/reply.json", ['response' => 'x', 'alert' => false]));
        self::assertJsonError(403, self::call('POST', '/tickets/tasks.json', ['title' => 'x', 'departmentId' => self::SUPPORT]));
    }

    // ---------------------------------------------------------------
    // Tasks
    // ---------------------------------------------------------------

    public static function taskUrls(): array
    {
        return [
            'current' => [
                '/tickets/tasks.json',
                '/tickets/tasks/%s.json',
                '/tickets/tasks/%s.json',
                '/tickets/tasks/%s.json',
                '/tickets/tasks/search.json',
            ],
            'of 2.x' => [
                '/tickets-tasks-create.php',
                '/tickets-tasks-get.php/%s.json',
                '/tickets-tasks-update.php/%s.json',
                '/tickets-tasks-delete.php/%s.json',
                '/tickets-tasks-search.php',
            ],
        ];
    }

    #[Test]
    #[DataProvider('taskUrls')]
    public function aTaskIsCreatedFoundChangedAndDeleted(
        string $create,
        string $get,
        string $update,
        string $delete,
        string $search
    ): void {
        $number = self::createTicket(self::uniqueSubject('Task ticket'));
        $title = self::uniqueSubject('Task');

        $created = self::ok('POST', $create, [
            'title' => $title,
            'description' => 'Smoke task text',
            'ticketNumber' => $number,
            'departmentId' => self::SUPPORT,
            'staffId' => 1,
        ], 201);
        $task = (string)$created['number'];
        $this->assertSame($title, $created['title']);

        $read = self::ok('GET', sprintf($get, $task));
        $this->assertSame('open', strtolower($read['status']));
        $this->assertSame($number, (string)$read['ticket']['number']);
        $this->assertStringContainsString('Smoke task text', json_encode($read['thread'], JSON_THROW_ON_ERROR));

        $found = self::ok('GET', $search . '?ticket=' . $number);
        $this->assertSame(1, $found['total']);
        $this->assertSame([$task], array_map('strval', array_column($found['tasks'], 'number')));

        $changed = self::ok('PATCH', sprintf($update, $task), [
            'title' => $title . ' changed',
            'dueDate' => '2099-01-31 12:00',
            'departmentId' => self::SALES,
            'note' => 'Smoke task note',
        ]);
        $this->assertSame($title . ' changed', $changed['title']);
        $this->assertNotSame([], $changed['changed']);
        $this->assertStringContainsString('2099-01-31', (string)$changed['duedate']);

        $closed = self::ok('PATCH', sprintf($update, $task), ['status' => 'closed']);
        $this->assertSame('closed', strtolower($closed['status']));

        self::ok('DELETE', sprintf($delete, $task), ['comments' => 'Smoke test']);
        self::assertJsonError(404, self::call('GET', sprintf($get, $task)));
    }

    #[Test]
    public function anInvalidTaskChangeChangesNothing(): void
    {
        $title = self::uniqueSubject('Task invalid');
        $task = (string)self::ok('POST', '/tickets/tasks.json', ['title' => $title, 'departmentId' => self::SUPPORT], 201)['number'];

        self::assertJsonError(404, self::call('PATCH', "/tickets/tasks/{$task}.json", ['title' => 'x', 'staffId' => 999999]));
        self::assertJsonError(400, self::call('PATCH', "/tickets/tasks/{$task}.json", ['title' => 'x', 'unknown' => 1]));

        $this->assertSame($title, self::ok('GET', "/tickets/tasks/{$task}.json")['title']);
    }

    // ---------------------------------------------------------------
    // Knowledge base
    // ---------------------------------------------------------------

    public static function kbUrls(): array
    {
        return [
            'current' => [[
                'list' => '/kb/categories.json',
                'category create' => '/kb/categories.json',
                'category update' => '/kb/categories/%s.json',
                'search' => '/kb/articles/search.json',
                'create' => '/kb/articles.json',
                'get' => '/kb/articles/%s.json',
                'update' => '/kb/articles/%s.json',
            ]],
            'of 2.x' => [[
                'list' => '/kb-categories-list.php',
                'category create' => '/kb-categories-create.php',
                'category update' => '/kb-categories-update.php/%s.json',
                'search' => '/kb-faq-search.php',
                'create' => '/kb-faq-create.php',
                'get' => '/kb-faq-get.php/%s.json',
                'update' => '/kb-faq-update.php/%s.json',
            ]],
        ];
    }

    /**
     * @param array<string, string> $url
     */
    #[Test]
    #[DataProvider('kbUrls')]
    public function categoriesAndArticlesAreCreatedFoundAndChanged(array $url): void
    {
        $name = self::uniqueSubject('Category');
        $category = self::ok('POST', $url['category create'], ['name' => $name, 'description' => 'Smoke'], 201);
        $this->assertSame($name, $category['name']);
        $category = self::ok('PATCH', sprintf($url['category update'], $category['id']), ['visibility' => 'internal']);
        $this->assertSame('internal', $category['visibility']);
        $this->assertStringContainsString($name, json_encode(self::ok('GET', $url['list']), JSON_THROW_ON_ERROR));

        $question = self::uniqueSubject('Question');
        $article = self::ok('POST', $url['create'], [
            'question' => $question,
            'answer' => '<p>Smoke answer</p>',
            'categoryId' => $category['id'],
        ], 201);
        $this->assertSame('internal', $article['visibility']);

        $read = self::ok('GET', sprintf($url['get'], $article['id']));
        $this->assertStringContainsString('Smoke answer', $read['answer']);

        $found = self::ok('GET', $url['search'] . '?query=' . rawurlencode($question));
        $this->assertStringContainsString($question, json_encode($found, JSON_THROW_ON_ERROR));

        $changed = self::ok('PATCH', sprintf($url['update'], $article['id']), ['question' => $question . ' v2']);
        $this->assertSame($question . ' v2', $changed['question']);
        $this->assertStringContainsString('Smoke answer', $changed['answer']);
    }

    // ---------------------------------------------------------------
    // Rename a ticket
    // ---------------------------------------------------------------

    #[Test]
    public function aTicketIsRenamedAndClosedInOneRequest(): void
    {
        $number = self::createTicket(self::uniqueSubject('Rename'));
        $subject = self::uniqueSubject('Umbenannt ä & ö');

        $response = self::call('PATCH', "/tickets/{$number}.json", [
            'subject' => $subject,
            'feedback' => false,
            'statusId' => self::closedStatus(),
        ]);

        $this->assertSame(200, $response->status, $response->body);
        $this->assertSame($number, trim($response->body));
        $ticket = self::ok('GET', "/tickets/{$number}.json");
        $this->assertSame($subject, $ticket['subject']);
        $this->assertSame('Closed', $ticket['status']);
        // The search reads the subject from osTicket's ticket data table
        $found = self::ok('GET', '/tickets/search.json?query=' . rawurlencode($subject));
        $this->assertSame([$number], array_map('strval', array_column($found, 'number')));

        self::assertJsonError(400, self::call('PATCH', "/tickets/{$number}.json", ['subject' => '<b>x</b>']));
    }

    // ---------------------------------------------------------------
    // URLs of the 2.x scripts
    // ---------------------------------------------------------------

    #[Test]
    public function theTicketUrlsOfTheOldScriptsStillWork(): void
    {
        $subject = self::uniqueSubject('Old URLs');
        $number = self::createTicket($subject);

        $ticket = self::ok('GET', "/tickets-get.php/{$number}.json");
        $this->assertSame(self::ok('GET', "/tickets/{$number}.json"), $ticket);
        $xml = self::call('GET', "/tickets-get.php/{$number}.xml");
        $this->assertSame($subject, (string)$xml->xml()->subject);
        $this->assertSame(self::ok('GET', '/tickets/statuses'), self::ok('GET', '/tickets-statuses.php'));
        $this->assertSame(self::ok('GET', '/tickets/stats'), self::ok('GET', '/tickets-stats.php'));
        $found = self::ok('GET', '/tickets-search.php?query=' . rawurlencode($subject));
        $this->assertSame([$number], array_map('strval', array_column($found, 'number')));

        $updated = self::call('PATCH', "/tickets-update.php/{$number}.json", ['note' => 'Smoke old update']);
        $this->assertSame(200, $updated->status, $updated->body);
        $this->assertSame($number, trim($updated->body));
        $this->assertStringContainsString('Smoke old update', self::call('GET', "/tickets/{$number}.json")->body);

        // An unknown file is not told apart from one the key may not read
        self::assertJsonError(403, self::call('GET', '/tickets-attachment-download.php/999999.json'));
        // Without the Subticket Manager plugin: its message, so the route was reached
        foreach (
            [
                ['GET', "/tickets-subtickets-parent.php/{$number}.json"],
                ['GET', "/tickets-subtickets-list.php/{$number}.json"],
                ['DELETE', "/tickets-subtickets-unlink.php/{$number}.json"],
            ] as [$method, $path]
        ) {
            $response = self::call($method, $path);
            self::assertJsonError(500, $response);
            $this->assertStringContainsString('Subticket', $response->json()['message']);
        }

        $deleted = self::call('DELETE', "/tickets-delete.php/{$number}.json");
        $this->assertSame(200, $deleted->status, $deleted->body);
        self::assertJsonError(404, self::call('GET', "/tickets-get.php/{$number}.json"));
    }

    #[Test]
    public function aTicketAttachmentIsServedByBothUrls(): void
    {
        $number = self::createTicket(self::uniqueSubject('Attachment'), [
            'attachments' => [['smoke.txt' => 'data:text/plain;base64,' . base64_encode('Smoke file')]],
        ]);
        $thread = self::ok('GET', "/tickets/{$number}.json")['thread'];
        $attachments = array_merge(...array_column($thread, 'attachments'));
        $this->assertCount(1, $attachments);
        $id = $attachments[0]['file_id'];

        $current = self::ok('GET', "/tickets/attachments/{$id}.json");
        $this->assertStringContainsString(base64_encode('Smoke file'), json_encode($current, JSON_THROW_ON_ERROR));
        $this->assertSame($current, self::ok('GET', "/tickets-attachment-download.php/{$id}.json"));
    }

    // ---------------------------------------------------------------
    // Keys and permissions
    // ---------------------------------------------------------------

    /**
     * @return array<string, array{0: string, 1: string, 2?: array<string, mixed>}>
     */
    public static function endpointsOfAKey(): array
    {
        return [
            'reply' => ['POST', '/tickets/1/reply.json', ['response' => 'x', 'alert' => false]],
            'old reply' => ['POST', '/tickets-reply.php/1.json', ['response' => 'x', 'alert' => false]],
            'task' => ['GET', '/tickets/tasks/1.json'],
            'old task' => ['GET', '/tickets-tasks-get.php/1.json'],
            'task search' => ['GET', '/tickets/tasks/search'],
            'task create' => ['POST', '/tickets/tasks.json', ['title' => 'x']],
            'task update' => ['PATCH', '/tickets/tasks/1.json', ['title' => 'x']],
            'old task update' => ['PATCH', '/tickets-tasks-update.php/1.json', ['title' => 'x']],
            'task delete' => ['DELETE', '/tickets/tasks/1.json'],
            'old task delete' => ['DELETE', '/tickets-tasks-delete.php/1.json'],
            'categories' => ['GET', '/kb/categories.json'],
            'category create' => ['POST', '/kb/categories.json', ['name' => 'x']],
            'category update' => ['PATCH', '/kb/categories/1.json', ['name' => 'x']],
            'article' => ['GET', '/kb/articles/1.json'],
            'article search' => ['GET', '/kb/articles/search'],
            'article create' => ['POST', '/kb/articles.json', ['question' => 'x']],
            'article update' => ['PATCH', '/kb/articles/1.json', ['question' => 'x']],
            'old article update' => ['PATCH', '/kb-faq-update.php/1.json', ['question' => 'x']],
            'old ticket get' => ['GET', '/tickets-get.php/1.json'],
            'old ticket update' => ['PATCH', '/tickets-update.php/1.json', ['note' => 'x']],
            'old ticket delete' => ['DELETE', '/tickets-delete.php/1.json'],
            'old attachment' => ['GET', '/tickets-attachment-download.php/1.json'],
        ];
    }

    /**
     * @param array<string, mixed>|null $data
     */
    #[Test]
    #[DataProvider('endpointsOfAKey')]
    public function everyEndpointNeedsAKeyAndItsPermission(string $method, string $path, ?array $data = null): void
    {
        self::assertJsonError(401, self::request($method, $path, null, $data === null ? null : '{"x":1}'));
        self::assertJsonError(403, self::call($method, $path, $data, self::keyWithoutPermissions()));
    }

    #[Test]
    public function aWrongMethodOnAnOldUrlReturns405(): void
    {
        $response = self::call('GET', '/tickets-reply.php/1.json');

        self::assertJsonError(405, $response);
        $this->assertSame('POST', $response->headers['allow'] ?? null);
    }

    private static function closedStatus(): int
    {
        $ids = array_column(self::ok('GET', '/tickets/statuses.json'), 'id', 'name');

        return (int)$ids['Closed'];
    }
}
