<?php

declare(strict_types=1);

namespace ApiEndpoints\Controllers;

require_once __DIR__ . '/AgentApiController.php';
require_once __DIR__ . '/../Services/TaskService.php';

use ApiEndpoints\Enums\Permission;
use ApiEndpoints\Exceptions\ApiException;
use ApiEndpoints\Exceptions\ForbiddenException;
use ApiEndpoints\Services\TaskService;
use Staff;

/**
 * Task API Controller
 *
 * Reading needs only the permission of the API key. Changes also run as the
 * agent of the setting "Tasks as Agent", whose role osTicket checks per
 * department.
 */
class TaskApiController extends AgentApiController
{
    /**
     * Get a task with its thread
     *
     * @return array<string, mixed>
     * @throws ApiException 401/403 key or permission, 404 unknown task
     */
    public function getTask(string $number): array
    {
        $this->authorize(Permission::ReadTasks);

        return TaskService::getInstance()->getTask($number);
    }

    /**
     * Search tasks
     *
     * @param array<string|int, mixed> $params
     * @return array<string, mixed>
     * @throws ApiException 401/403 key or permission, 400 invalid filter
     */
    public function searchTasks(array $params): array
    {
        $this->authorize(Permission::SearchTasks);

        return TaskService::getInstance()->searchTasks($params);
    }

    /**
     * Create a task
     *
     * @param array<string|int, mixed> $data
     * @return array<string, mixed>
     * @throws ApiException 401/403 key, permission or agent, 400 invalid input
     */
    public function createTask(array $data): array
    {
        $this->authorize(Permission::CreateTasks);

        return TaskService::getInstance()->createTask($this->taskAgent(), $data);
    }

    /**
     * Update a task
     *
     * @param array<string|int, mixed> $data
     * @return array<string, mixed>
     * @throws ApiException 401/403 key, permission or agent, 404 unknown task, 400 invalid input
     */
    public function updateTask(string $number, array $data): array
    {
        $this->authorize(Permission::UpdateTasks);

        return TaskService::getInstance()->updateTask($this->taskAgent(), $number, $data);
    }

    /**
     * Delete a task
     *
     * @return array<string, mixed>
     * @throws ApiException 401/403 key, permission or agent, 404 unknown task
     */
    public function deleteTask(string $number, ?string $comments = null): array
    {
        $this->authorize(Permission::DeleteTasks);

        return TaskService::getInstance()->deleteTask($this->taskAgent(), $number, $comments);
    }

    /**
     * The agent tasks are changed as ("Tasks as Agent" setting)
     *
     * @throws ForbiddenException If no agent is configured or it is inactive
     */
    private function taskAgent(): Staff
    {
        return $this->configuredAgent(
            'task_agent',
            'Task changes are disabled: set "Tasks as Agent" in the API Endpoints plugin settings',
            'The configured task agent does not exist or is inactive'
        );
    }
}
