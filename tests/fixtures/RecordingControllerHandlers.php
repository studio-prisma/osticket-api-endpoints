<?php

declare(strict_types=1);

use ApiEndpoints\ApiEndpointHandlers;
use ApiEndpoints\ApiRequestParser;
use ApiEndpoints\Controllers\ExtendedTicketApiController;
use ApiEndpoints\Controllers\KbApiController;
use ApiEndpoints\Controllers\ReplyApiController;
use ApiEndpoints\Controllers\SubticketApiController;
use ApiEndpoints\Controllers\TaskApiController;
use ApiEndpoints\Enums\Permission;

require_once __DIR__ . '/../../lib/ApiEndpointHandlers.php';
require_once __DIR__ . '/../../lib/Controllers/KbApiController.php';
require_once __DIR__ . '/../../lib/Controllers/ReplyApiController.php';
require_once __DIR__ . '/../../lib/Controllers/SubticketApiController.php';
require_once __DIR__ . '/../../lib/Controllers/TaskApiController.php';

/**
 * The real endpoint handlers, with controllers that only record the call
 *
 * Routes run through the real handler methods (signatures, request parsing,
 * response format); the controller methods they reach answer with
 * self::$result, or throw self::$failure.
 */
class RecordingControllerHandlers extends ApiEndpointHandlers
{
    /** @var list<array{0: string, 1: list<mixed>}> */
    public static array $calls = [];

    /** @var mixed What the controller doubles return */
    public static mixed $result = ['ok' => true];

    public static ?Throwable $failure = null;

    /** @var string|null Raw request body; null reads php://input */
    public static ?string $body = null;

    public static function reset(): void
    {
        self::$calls = [];
        self::$result = ['ok' => true];
        self::$failure = null;
        self::$body = null;
    }

    protected function requestParser(): ApiRequestParser
    {
        return self::$body === null
            ? parent::requestParser()
            : new ApiRequestParser(fn(): string => (string)self::$body);
    }

    /**
     * @param list<mixed> $args
     */
    public static function record(string $method, array $args): mixed
    {
        self::$calls[] = [$method, $args];
        if (self::$failure !== null) {
            throw self::$failure;
        }

        return self::$result;
    }

    protected function ticketController(): ExtendedTicketApiController
    {
        return new class (null) extends ExtendedTicketApiController {
            public function getTicket(string|int $ticketIdentifier): array
            {
                return (array)RecordingControllerHandlers::record('getTicket', [$ticketIdentifier]);
            }

            public function authorizeUpdate(): API
            {
                return new API(['key' => 'recording-key']);
            }

            public function update(string $ticketNumber, array $data, bool $skipPermissionCheck = false): Ticket
            {
                RecordingControllerHandlers::record('update', [$ticketNumber, $data]);
                return new Ticket(['id' => 10, 'number' => $ticketNumber]);
            }

            public function deleteTicket(string|int $ticketNumber): string
            {
                RecordingControllerHandlers::record('deleteTicket', [$ticketNumber]);
                return (string)$ticketNumber;
            }

            public function searchTickets(array $params): array
            {
                return (array)RecordingControllerHandlers::record('searchTickets', [$params]);
            }

            public function getTicketStats(): array
            {
                return (array)RecordingControllerHandlers::record('getTicketStats', []);
            }

            public function getTicketStatuses(): array
            {
                return (array)RecordingControllerHandlers::record('getTicketStatuses', []);
            }

            public function downloadAttachment(int $fileId): array
            {
                return (array)RecordingControllerHandlers::record('downloadAttachment', [$fileId]);
            }
        };
    }

    protected function subticketController(): SubticketApiController
    {
        return new class (null) extends SubticketApiController {
            public function requireSubticketPermission(): void
            {
            }

            public function getList(string $parentNumber): array
            {
                return (array)RecordingControllerHandlers::record('getList', [$parentNumber]);
            }

            public function createLink(string $parentNumber, string $childNumber): array
            {
                return (array)RecordingControllerHandlers::record('createLink', [$parentNumber, $childNumber]);
            }

            public function getParent(string $childNumber): array
            {
                return (array)RecordingControllerHandlers::record('getParent', [$childNumber]);
            }

            public function unlinkChild(string $childNumber): array
            {
                return (array)RecordingControllerHandlers::record('unlinkChild', [$childNumber]);
            }
        };
    }

    protected function replyController(): ReplyApiController
    {
        return new class (null) extends ReplyApiController {
            public function authorize(Permission $permission): void
            {
            }

            public function reply(string $ticketNumber, array $data): array
            {
                return (array)RecordingControllerHandlers::record('reply', [$ticketNumber, $data]);
            }
        };
    }

    protected function taskController(): TaskApiController
    {
        return new class (null) extends TaskApiController {
            public function authorize(Permission $permission): void
            {
            }

            public function getTask(string $number): array
            {
                return (array)RecordingControllerHandlers::record('getTask', [$number]);
            }

            public function searchTasks(array $params): array
            {
                return (array)RecordingControllerHandlers::record('searchTasks', [$params]);
            }

            public function createTask(array $data): array
            {
                return (array)RecordingControllerHandlers::record('createTask', [$data]);
            }

            public function updateTask(string $number, array $data): array
            {
                return (array)RecordingControllerHandlers::record('updateTask', [$number, $data]);
            }

            public function deleteTask(string $number, ?string $comments = null): array
            {
                return (array)RecordingControllerHandlers::record('deleteTask', [$number, $comments]);
            }
        };
    }

    protected function kbController(): KbApiController
    {
        return new class (null) extends KbApiController {
            public function authorize(Permission $permission): void
            {
            }

            public function listKbCategories(): array
            {
                return (array)RecordingControllerHandlers::record('listKbCategories', []);
            }

            public function createKbCategory(array $data): array
            {
                return (array)RecordingControllerHandlers::record('createKbCategory', [$data]);
            }

            public function updateKbCategory(string $id, array $data): array
            {
                return (array)RecordingControllerHandlers::record('updateKbCategory', [$id, $data]);
            }

            public function searchKbArticles(array $params): array
            {
                return (array)RecordingControllerHandlers::record('searchKbArticles', [$params]);
            }

            public function getKbArticle(string $id): array
            {
                return (array)RecordingControllerHandlers::record('getKbArticle', [$id]);
            }

            public function createKbArticle(array $data): array
            {
                return (array)RecordingControllerHandlers::record('createKbArticle', [$data]);
            }

            public function updateKbArticle(string $id, array $data): array
            {
                return (array)RecordingControllerHandlers::record('updateKbArticle', [$id, $data]);
            }
        };
    }
}
