<?php

/**
 * The URLs of the endpoint scripts that versions up to 2.10.0 used
 *
 * Those versions copied one script per endpoint into osTicket's /api/
 * directory (/api/tickets-get.php/{number}.json). Clients of this plugin
 * still call these URLs, so every one of them stays as a second route to the
 * same handler: same permission checks, same parameters, same responses.
 *
 * No file is needed for that. Once the old script is gone, osTicket's own
 * api/.htaccess sends the request to api/http.php like any other URL, and
 * the dispatcher sees the path /tickets-get.php/{number}.json. A script file
 * that is still there is served by the web server itself and answers 404
 * (see lib/ApiBootstrap.php), so old files have to be removed; the plugin
 * does that during the upgrade when it may write to /api/.
 */

declare(strict_types=1);

namespace ApiEndpoints;

final class LegacyUrlRoutes
{
    /**
     * Scripts whose URL ends with .php, with an optional format after it,
     * each with its HTTP methods and the ApiEndpointHandlers method
     */
    private const WITHOUT_PARAMETER = [
        'tickets-search' => ['GET' => 'searchTickets'],
        'tickets-stats' => ['GET' => 'getTicketStats'],
        'tickets-statuses' => ['GET' => 'getTicketStatuses'],
        'tickets-tasks-search' => ['GET' => 'searchTasks'],
        'tickets-tasks-create' => ['POST' => 'createTask'],
        'kb-categories-list' => ['GET' => 'listKbCategories'],
        'kb-categories-create' => ['POST' => 'createKbCategory'],
        'kb-faq-search' => ['GET' => 'searchKbArticles'],
        'kb-faq-create' => ['POST' => 'createKbArticle'],
    ];

    /**
     * Scripts called with a ticket or task number: /{script}.php/{number}.{format}
     */
    private const WITH_NUMBER = [
        'tickets-get' => ['GET' => 'getTicket'],
        'tickets-update' => ['PATCH' => 'updateTicket', 'PUT' => 'updateTicket'],
        'tickets-delete' => ['DELETE' => 'deleteTicket'],
        'tickets-reply' => ['POST' => 'replyToTicket'],
        'tickets-subtickets-list' => ['GET' => 'listSubtickets'],
        'tickets-subtickets-create' => ['POST' => 'linkSubticket'],
        'tickets-subtickets-parent' => ['GET' => 'getParentTicket'],
        'tickets-subtickets-unlink' => ['DELETE' => 'unlinkParent'],
        'tickets-tasks-get' => ['GET' => 'getTask'],
        'tickets-tasks-update' => ['PATCH' => 'updateTask', 'PUT' => 'updateTask'],
        'tickets-tasks-delete' => ['DELETE' => 'deleteTask'],
    ];

    /**
     * Scripts called with a numeric ID: /{script}.php/{id}.{format}
     */
    private const WITH_ID = [
        'tickets-attachment-download' => ['GET' => 'downloadAttachment'],
        'kb-categories-update' => ['PATCH' => 'updateKbCategory', 'PUT' => 'updateKbCategory'],
        'kb-faq-get' => ['GET' => 'getKbArticle'],
        'kb-faq-update' => ['PATCH' => 'updateKbArticle', 'PUT' => 'updateKbArticle'],
    ];

    /**
     * Old URL patterns in the form of ApiEndpointRoutes::definitions()
     *
     * @return list<array{0: string, 1: array<string, string>}>
     */
    public static function definitions(): array
    {
        $definitions = [];
        foreach (self::WITHOUT_PARAMETER as $script => $methods) {
            $definitions[] = [self::pattern($script, ApiEndpointRoutes::OPTIONAL_FORMAT), $methods];
        }
        foreach (self::WITH_NUMBER as $script => $methods) {
            $definitions[] = [
                self::pattern($script, '/' . ApiEndpointRoutes::NUMBER . ApiEndpointRoutes::FORMAT),
                $methods,
            ];
        }
        foreach (self::WITH_ID as $script => $methods) {
            $definitions[] = [
                self::pattern($script, '/(?P<id>\d{1,10})' . ApiEndpointRoutes::FORMAT),
                $methods,
            ];
        }

        return $definitions;
    }

    private static function pattern(string $script, string $rest): string
    {
        return '^/' . preg_quote($script, '/') . '\.php' . $rest . '$';
    }
}
