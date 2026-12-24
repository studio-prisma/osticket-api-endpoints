<?php

/**
 * Handlers of the plugin's api dispatcher routes
 *
 * ApiEndpointRoutes maps each URL and HTTP method to one method of this
 * class. osTicket's dispatcher passes the URL parts positionally: first the
 * ticket number or file ID, then the format. A route with an optional format
 * passes no format when the URL has none, hence the 'json' defaults.
 *
 * Every handler sends the response and ends the request (Http::response()
 * exits), errors included, in the format of the URL. Authentication and
 * permission checks are done by the controllers; request bodies are read
 * by ApiRequestParser.
 */

declare(strict_types=1);

namespace ApiEndpoints;

require_once __DIR__ . '/Http/ApiBootstrap.php';
require_once __DIR__ . '/ApiRequestParser.php';
require_once __DIR__ . '/Exceptions.php';
require_once __DIR__ . '/Enums/Permission.php';

use ApiEndpoints\Controllers\ExtendedTicketApiController;
use ApiEndpoints\Controllers\KbApiController;
use ApiEndpoints\Controllers\ReplyApiController;
use ApiEndpoints\Controllers\SubticketApiController;
use ApiEndpoints\Controllers\TaskApiController;
use ApiEndpoints\Enums\Permission;
use ApiEndpoints\Exceptions\ValidationException;
use ApiEndpoints\Http\ApiBootstrap;

class ApiEndpointHandlers
{
    /**
     * Defaults of the search parameters that the query string can override
     */
    private const SEARCH_DEFAULTS = [
        'limit' => 20,
        'offset' => 0,
        'sort' => 'created',
        'email' => null,
    ];

    /**
     * GET /tickets/{number}.{format}
     */
    public function getTicket(string $number, string $format = 'json'): void
    {
        ApiBootstrap::forFormat($format)->execute(
            fn() => $this->ticketController()->getTicket($number)
        );
    }

    /**
     * PATCH|PUT /tickets/{number}.{format}
     *
     * Answers with the ticket number as plain text.
     */
    public function updateTicket(string $number, string $format = 'json'): void
    {
        ApiBootstrap::forFormat($format)->execute(function () use ($number, $format) {
            $controller = $this->ticketController();
            // Authenticate before the body is read: 401 whatever the body is
            $controller->authorizeUpdate();
            $data = $this->requestParser()->parse($format, anyXmlRoot: true);

            return $controller->update($number, $data)->getNumber();
        });
    }

    /**
     * DELETE /tickets/{number}.{format}
     *
     * Answers with the deleted ticket number as plain text.
     */
    public function deleteTicket(string $number, string $format = 'json'): void
    {
        ApiBootstrap::forFormat($format)->execute(
            fn() => $this->ticketController()->deleteTicket($number)
        );
    }

    /**
     * GET /tickets/search[.{format}]?query=...
     */
    public function searchTickets(string $format = 'json'): void
    {
        $api = ApiBootstrap::forFormat($format);
        $params = $api->parseQueryParams(self::SEARCH_DEFAULTS);

        $api->execute(fn() => $this->ticketController()->searchTickets($params));
    }

    /**
     * GET /tickets/stats[.{format}]
     */
    public function getTicketStats(string $format = 'json'): void
    {
        ApiBootstrap::forFormat($format)->execute(
            fn() => $this->ticketController()->getTicketStats()
        );
    }

    /**
     * GET /tickets/statuses[.{format}]
     */
    public function getTicketStatuses(string $format = 'json'): void
    {
        ApiBootstrap::forFormat($format)->execute(
            fn() => $this->ticketController()->getTicketStatuses()
        );
    }

    /**
     * GET /tickets/attachments/{fileId}.{format}
     */
    public function downloadAttachment(string $fileId, string $format = 'json'): void
    {
        ApiBootstrap::forFormat($format)->execute(
            fn() => $this->ticketController()->downloadAttachment((int)$fileId)
        );
    }

    /**
     * GET /tickets/{number}/subtickets.{format}
     */
    public function listSubtickets(string $number, string $format = 'json'): void
    {
        ApiBootstrap::forFormat($format)->execute(
            fn() => $this->subticketController()->getList($number)
        );
    }

    /**
     * POST /tickets/{number}/subtickets.{format} with body {"childId": "..."}
     */
    public function linkSubticket(string $number, string $format = 'json'): void
    {
        ApiBootstrap::forFormat($format)->execute(function () use ($number, $format) {
            $controller = $this->subticketController();
            // Authenticate before the body is read: 401 whatever the body is
            $controller->requireSubticketPermission();
            $data = $this->requestParser()->parse($format, anyXmlRoot: true);

            $childNumber = isset($data['childId']) && is_scalar($data['childId'])
                ? (string)$data['childId']
                : '';
            if ($childNumber === '') {
                throw new ValidationException('Missing childId in request body');
            }

            return $controller->createLink($number, $childNumber);
        });
    }

    /**
     * GET /tickets/{number}/parent.{format}
     */
    public function getParentTicket(string $number, string $format = 'json'): void
    {
        ApiBootstrap::forFormat($format)->execute(
            fn() => $this->subticketController()->getParent($number)
        );
    }

    /**
     * DELETE /tickets/{number}/parent.{format}
     */
    public function unlinkParent(string $number, string $format = 'json'): void
    {
        ApiBootstrap::forFormat($format)->execute(
            fn() => $this->subticketController()->unlinkChild($number)
        );
    }

    // =========================================================================
    // Replies, tasks, knowledge base
    // The request body is JSON for these routes; the format of the URL only
    // decides the format of the response.
    // =========================================================================

    /**
     * POST /tickets/{number}/reply.{format}
     */
    public function replyToTicket(string $number, string $format = 'json'): void
    {
        ApiBootstrap::forFormat($format)->execute(function () use ($number) {
            $controller = $this->replyController();
            // Authenticate before the body is read: 401 whatever the body is
            $controller->authorize(Permission::ReplyTickets);

            return $controller->reply($number, $this->jsonBody());
        });
    }

    /**
     * GET /tickets/tasks/{number}.{format}
     */
    public function getTask(string $number, string $format = 'json'): void
    {
        ApiBootstrap::forFormat($format)->execute(
            fn() => $this->taskController()->getTask($number)
        );
    }

    /**
     * GET /tickets/tasks/search[.{format}]
     */
    public function searchTasks(string $format = 'json'): void
    {
        $api = ApiBootstrap::forFormat($format);
        $params = $api->parseQueryParams();

        $api->execute(fn() => $this->taskController()->searchTasks($params));
    }

    /**
     * POST /tickets/tasks.{format}
     *
     * Answers 201 with the task.
     */
    public function createTask(string $format = 'json'): void
    {
        ApiBootstrap::forFormat($format)->execute(function () {
            $controller = $this->taskController();
            $controller->authorize(Permission::CreateTasks);

            return $controller->createTask($this->jsonBody());
        }, 201);
    }

    /**
     * PATCH|PUT /tickets/tasks/{number}.{format}
     */
    public function updateTask(string $number, string $format = 'json'): void
    {
        ApiBootstrap::forFormat($format)->execute(function () use ($number) {
            $controller = $this->taskController();
            $controller->authorize(Permission::UpdateTasks);

            return $controller->updateTask($number, $this->jsonBody());
        });
    }

    /**
     * DELETE /tickets/tasks/{number}.{format} with an optional body {"comments": "..."}
     */
    public function deleteTask(string $number, string $format = 'json'): void
    {
        ApiBootstrap::forFormat($format)->execute(function () use ($number) {
            $controller = $this->taskController();
            $controller->authorize(Permission::DeleteTasks);
            $comments = $this->jsonBody(required: false)['comments'] ?? null;
            if ($comments !== null && !is_string($comments)) {
                throw new ValidationException('comments must be a string');
            }

            return $controller->deleteTask($number, $comments);
        });
    }

    /**
     * GET /kb/categories.{format}
     */
    public function listKbCategories(string $format = 'json'): void
    {
        ApiBootstrap::forFormat($format)->execute(
            fn() => $this->kbController()->listKbCategories()
        );
    }

    /**
     * POST /kb/categories.{format}
     *
     * Answers 201 with the category.
     */
    public function createKbCategory(string $format = 'json'): void
    {
        ApiBootstrap::forFormat($format)->execute(function () {
            $controller = $this->kbController();
            $controller->authorize(Permission::WriteKb);

            return $controller->createKbCategory($this->jsonBody());
        }, 201);
    }

    /**
     * PATCH|PUT /kb/categories/{id}.{format}
     */
    public function updateKbCategory(string $id, string $format = 'json'): void
    {
        ApiBootstrap::forFormat($format)->execute(function () use ($id) {
            $controller = $this->kbController();
            $controller->authorize(Permission::WriteKb);

            return $controller->updateKbCategory($id, $this->jsonBody());
        });
    }

    /**
     * GET /kb/articles/search[.{format}]
     */
    public function searchKbArticles(string $format = 'json'): void
    {
        $api = ApiBootstrap::forFormat($format);
        $params = $api->parseQueryParams();

        $api->execute(fn() => $this->kbController()->searchKbArticles($params));
    }

    /**
     * GET /kb/articles/{id}.{format}
     */
    public function getKbArticle(string $id, string $format = 'json'): void
    {
        ApiBootstrap::forFormat($format)->execute(
            fn() => $this->kbController()->getKbArticle($id)
        );
    }

    /**
     * POST /kb/articles.{format}
     *
     * Answers 201 with the article.
     */
    public function createKbArticle(string $format = 'json'): void
    {
        ApiBootstrap::forFormat($format)->execute(function () {
            $controller = $this->kbController();
            $controller->authorize(Permission::WriteKb);

            return $controller->createKbArticle($this->jsonBody());
        }, 201);
    }

    /**
     * PATCH|PUT /kb/articles/{id}.{format}
     */
    public function updateKbArticle(string $id, string $format = 'json'): void
    {
        ApiBootstrap::forFormat($format)->execute(function () use ($id) {
            $controller = $this->kbController();
            $controller->authorize(Permission::WriteKb);

            return $controller->updateKbArticle($id, $this->jsonBody());
        });
    }

    /**
     * A known URL requested with a method it does not support
     *
     * @param list<string> $allowed Methods the URL supports
     * @param string $format Format of the URL
     * @return never
     */
    public function methodNotAllowed(array $allowed, string $format = 'json'): never
    {
        $methods = implode(', ', $allowed);
        if (!headers_sent()) {
            header('Allow: ' . $methods);
        }
        ApiBootstrap::sendErrorResponse(405, 'Method Not Allowed. Use ' . $methods, $format);
    }

    /**
     * JSON body of a request, as sent (without osTicket's conversions)
     *
     * @return array<string|int, mixed>
     * @throws ValidationException If the body is no JSON object, or empty although required
     */
    private function jsonBody(bool $required = true): array
    {
        return $this->requestParser()->parse('json', $required, coreFixup: false);
    }

    /**
     * Parser of the request body
     */
    protected function requestParser(): ApiRequestParser
    {
        return new ApiRequestParser();
    }

    protected function ticketController(): ExtendedTicketApiController
    {
        require_once __DIR__ . '/Controllers/ExtendedTicketApiController.php';

        return new ExtendedTicketApiController(null);
    }

    protected function subticketController(): SubticketApiController
    {
        require_once __DIR__ . '/Controllers/SubticketApiController.php';

        return new SubticketApiController(null);
    }

    protected function replyController(): ReplyApiController
    {
        require_once __DIR__ . '/Controllers/ReplyApiController.php';

        return new ReplyApiController(null);
    }

    protected function taskController(): TaskApiController
    {
        require_once __DIR__ . '/Controllers/TaskApiController.php';

        return new TaskApiController(null);
    }

    protected function kbController(): KbApiController
    {
        require_once __DIR__ . '/Controllers/KbApiController.php';

        return new KbApiController(null);
    }
}
