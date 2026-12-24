<?php

declare(strict_types=1);

namespace ApiEndpoints\Controllers;

require_once __DIR__ . '/AgentApiController.php';
require_once __DIR__ . '/../Services/KbService.php';

use ApiEndpoints\Enums\Permission;
use ApiEndpoints\Services\KbService;

/**
 * Knowledge Base API Controller
 *
 * FAQ articles and categories behind two permissions: can_read_kb and
 * can_write_kb; write does not imply read. FAQs have no department, so no
 * agent is involved. Nothing is ever deleted.
 */
class KbApiController extends AgentApiController
{
    /**
     * @return array<string, mixed>
     */
    public function listKbCategories(): array
    {
        $this->authorize(Permission::ReadKb);

        return KbService::getInstance()->listCategories();
    }

    /**
     * @param array<string|int, mixed> $data
     * @return array<string, mixed>
     */
    public function createKbCategory(array $data): array
    {
        $this->authorize(Permission::WriteKb);

        return KbService::getInstance()->createCategory($data);
    }

    /**
     * @param array<string|int, mixed> $data
     * @return array<string, mixed>
     */
    public function updateKbCategory(string $id, array $data): array
    {
        $this->authorize(Permission::WriteKb);

        return KbService::getInstance()->updateCategory($id, $data);
    }

    /**
     * @param array<string|int, mixed> $params
     * @return array<string, mixed>
     */
    public function searchKbArticles(array $params): array
    {
        $this->authorize(Permission::ReadKb);

        return KbService::getInstance()->searchArticles($params);
    }

    /**
     * @return array<string, mixed>
     */
    public function getKbArticle(string $id): array
    {
        $this->authorize(Permission::ReadKb);

        return KbService::getInstance()->getArticle($id);
    }

    /**
     * @param array<string|int, mixed> $data
     * @return array<string, mixed>
     */
    public function createKbArticle(array $data): array
    {
        $this->authorize(Permission::WriteKb);

        return KbService::getInstance()->createArticle($data);
    }

    /**
     * @param array<string|int, mixed> $data
     * @return array<string, mixed>
     */
    public function updateKbArticle(string $id, array $data): array
    {
        $this->authorize(Permission::WriteKb);

        return KbService::getInstance()->updateArticle($id, $data);
    }
}
