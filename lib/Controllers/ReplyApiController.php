<?php

declare(strict_types=1);

namespace ApiEndpoints\Controllers;

require_once __DIR__ . '/AgentApiController.php';

use ApiEndpoints\Enums\Permission;
use ApiEndpoints\Exceptions\ApiException;
use ApiEndpoints\Exceptions\ForbiddenException;
use ApiEndpoints\Exceptions\NotFoundException;
use ApiEndpoints\Exceptions\ValidationException;
use HtmlThreadEntryBody;
use Staff;
use TextThreadEntryBody;
use Ticket;

/**
 * Reply API Controller: public replies to the customer
 */
class ReplyApiController extends AgentApiController
{
    /** Maximum reply size in bytes (thread entry body is a TEXT column) */
    public const REPLY_MAX_BYTES = 65535;

    /**
     * Post a public reply to the customer
     *
     * Unlike the internal note of a ticket update, a reply is visible to the
     * customer and osTicket emails it to the recipients. It cannot be
     * recalled. That is why it needs its own permission (can_reply_tickets,
     * never implied by can_update_tickets) and an agent configured in the
     * plugin settings ("Reply as Agent"). The reply is posted as that agent,
     * with the same department, role and signature rules as in the staff UI.
     *
     * Markdown is not accepted: the Markdown Support plugin converts replies
     * for the email from $_POST at bootstrap, which a JSON request never
     * fills, so the customer would receive raw Markdown.
     *
     * @param string $ticketNumber Ticket number
     * @param array<string|int, mixed> $data Reply data:
     *   - response  (string, required) Reply text
     *   - format    (string) 'text' (default) or 'html'
     *   - replyTo   (string) 'all' (default, owner + active collaborators) or 'user' (owner only)
     *   - signature (string) 'mine' (default), 'dept' or 'none'
     *   - alert     (bool)   Send the reply email (default true)
     * @return array<string, mixed> Ticket number, thread entry ID and what was sent
     * @throws ApiException 400 invalid input, 401 key, 403 permission or agent, 404 ticket
     */
    public function reply(string $ticketNumber, array $data): array
    {
        $this->authorize(Permission::ReplyTickets);

        $ticket = Ticket::lookupByNumber($ticketNumber);
        if (!$ticket) {
            throw new NotFoundException('Ticket not found');
        }

        $text = $data['response'] ?? null;
        if (!is_string($text) || trim($text) === '') {
            throw new ValidationException('response is required');
        }
        if (strlen($text) > self::REPLY_MAX_BYTES) {
            throw new ValidationException(sprintf('response exceeds %d bytes', self::REPLY_MAX_BYTES));
        }

        $format = $this->replyOption($data, 'format', ['text', 'html'], 'text');
        $replyTo = $this->replyOption($data, 'replyTo', ['all', 'user'], 'all');
        $signature = $this->replyOption($data, 'signature', ['mine', 'dept', 'none'], 'mine');

        $alert = $data['alert'] ?? true;
        if (!is_bool($alert)) {
            throw new ValidationException('alert must be true or false');
        }

        $staff = $this->replyAgent();
        if (!$ticket->checkStaffPerm($staff, Ticket::PERM_REPLY)) {
            throw new ForbiddenException('The reply agent is not allowed to reply to this ticket');
        }

        $vars = [
            'response' => $format === 'html'
                ? new HtmlThreadEntryBody($text)
                : new TextThreadEntryBody($text),
            'reply-to' => $replyTo,
            'signature' => $signature,
            'staffId' => $staff->getId(),
            'poster' => $staff,
        ];

        // postReply() takes signature, sender name and template variables
        // from the global agent, like a reply typed in the staff UI.
        global $thisstaff;
        $previousStaff = $thisstaff;
        $thisstaff = $staff;
        $errors = [];
        try {
            // claim=false: an API reply must not assign the ticket
            $entry = $ticket->postReply($vars, $errors, $alert, false);
        } finally {
            $thisstaff = $previousStaff;
        }

        if (!$entry) {
            throw new ValidationException('Failed to post reply: ' . implode(', ', $errors));
        }

        return [
            'ticket' => $ticket->getNumber(),
            'entryId' => (int)$entry->getId(),
            'alerted' => $alert,
            'replyTo' => $replyTo,
            'agent' => (string)$staff->getName(),
        ];
    }

    /**
     * Read an enumerated reply option, falling back to its default
     *
     * @param list<string> $allowed
     * @param array<string|int, mixed> $data
     * @throws ValidationException If the value is not one of $allowed
     */
    private function replyOption(array $data, string $name, array $allowed, string $default): string
    {
        $value = $data[$name] ?? $default;
        if (!is_string($value) || !in_array($value, $allowed, true)) {
            throw new ValidationException(sprintf('%s must be one of: %s', $name, implode(', ', $allowed)));
        }

        return $value;
    }

    /**
     * The agent replies are posted as ("Reply as Agent" setting)
     *
     * @throws ForbiddenException If no agent is configured or it is inactive
     */
    private function replyAgent(): Staff
    {
        return $this->configuredAgent(
            'reply_agent',
            'Customer replies are disabled: set "Reply as Agent" in the API Endpoints plugin settings',
            'The configured reply agent does not exist or is inactive'
        );
    }
}
