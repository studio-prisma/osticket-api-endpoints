<?php

/**
 * Attachment Service
 *
 * Handles attachment download with security validation.
 * Serves a file only if it is attached to a thread entry of a ticket, or of
 * a task when the caller may read tasks.
 */

declare(strict_types=1);

namespace ApiEndpoints\Services;

require_once __DIR__ . '/../Exceptions.php';

use ApiEndpoints\Exceptions\ForbiddenException;
use ApiEndpoints\Exceptions\NotFoundException;
use ApiEndpoints\Exceptions\ValidationException;
use AttachmentFile;
use RuntimeException;

class AttachmentService
{
    /**
     * Download attachment by file ID
     *
     * Security: Verifies the file belongs to a ticket attachment (or, if
     * allowed, a task attachment) before returning content. Prevents
     * arbitrary file access.
     *
     * @param int $fileId The file ID from ost_file table
     * @param bool $includeTasks Whether files of task threads may be served
     * @return array {file_id, filename, mime_type, size, content (base64)}
     * @throws ValidationException 400 if file ID invalid
     * @throws ForbiddenException 403 if the file is not linked to a thread the caller may read
     * @throws NotFoundException 404 if file not found
     * @throws RuntimeException if file content cannot be read (answered as 500)
     */
    public function downloadAttachment(int $fileId, bool $includeTasks = false): array
    {
        if ($fileId < 1) {
            throw new ValidationException('Invalid file ID');
        }

        if (!$this->isThreadAttachment($fileId, $includeTasks)) {
            throw new ForbiddenException('Attachment not accessible');
        }

        // Load file object
        $file = AttachmentFile::lookup($fileId);
        if (!$file) {
            throw new NotFoundException('File not found');
        }

        // Read file content (safe for files up to ~10 MB)
        $content = $file->getData();
        if ($content === false || $content === null) {
            throw new RuntimeException('Failed to read file content');
        }

        return [
            'file_id' => (int)$file->getId(),
            'filename' => $file->getName(),
            'mime_type' => $file->getMimeType(),
            'size' => (int)$file->getSize(),
            'content' => base64_encode($content),
        ];
    }

    /**
     * Whether the file is attached to a thread entry of a ticket (or task)
     *
     * Files attached to other objects (FAQs, canned responses) are never
     * served, files of tasks only with $includeTasks. Without the table names nothing can be verified, so the
     * check fails closed.
     *
     * @param int $fileId The file ID
     * @return bool
     */
    private function isThreadAttachment(int $fileId, bool $includeTasks): bool
    {
        if (!defined('ATTACHMENT_TABLE') || !defined('THREAD_ENTRY_TABLE') || !defined('THREAD_TABLE')) {
            return false;
        }

        $sql = sprintf(
            "SELECT 1 FROM %s a"
            . " JOIN %s e ON e.id = a.object_id"
            . " JOIN %s t ON t.id = e.thread_id"
            . " WHERE a.file_id = %d AND a.type = 'H' AND %s"
            . " LIMIT 1",
            ATTACHMENT_TABLE,
            THREAD_ENTRY_TABLE,
            THREAD_TABLE,
            $fileId,
            $includeTasks ? "t.object_type IN ('T', 'A')" : "t.object_type = 'T'"
        );
        $result = db_query($sql);

        return $result && db_fetch_array($result);
    }

    // =========================================================================
    // Singleton Pattern
    // =========================================================================

    private static ?self $instance = null;

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }
}
