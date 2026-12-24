<?php

declare(strict_types=1);

use ApiEndpoints\Controllers\ReplyApiController;
use ApiEndpoints\Controllers\TaskApiController;
use ApiEndpoints\Enums\Permission;
use ApiEndpoints\Exceptions\ForbiddenException;
use ApiEndpoints\Exceptions\UnauthorizedException;
use ApiEndpoints\Services\PermissionChecker;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../lib/Controllers/ReplyApiController.php';
require_once __DIR__ . '/../../lib/Controllers/TaskApiController.php';
// Real plugin class for its static config cache (Plugin base is mocked)
require_once __DIR__ . '/../../class.ApiEndpointsPlugin.php';

/**
 * Access control of the task endpoints
 *
 * Every task endpoint needs its own API key permission; ticket permissions
 * never grant task access. Changes additionally need the "Tasks as Agent"
 * setting, which is separate from "Reply as Agent". These checks run
 * before any task is touched; the task operations themselves are covered
 * against a real osTicket in the devlab.
 */
#[CoversClass(TaskApiController::class)]
class TaskEndpointAccessTest extends TestCase
{
    protected function setUp(): void
    {
        API::$mockData = [];
        Staff::$mockData = [];
        Staff::$mockData['devadmin'] = new Staff(['id' => 7, 'name' => 'Dev Admin']);
        ApiEndpointsPlugin::$cached_config = ['task_agent' => 'devadmin'];
    }

    protected function tearDown(): void
    {
        ApiEndpointsPlugin::$cached_config = null;
    }

    private function useKey(array $permissions): void
    {
        API::$mockData['test-key'] = new API(['key' => 'test-api-key'] + $permissions);
    }

    /**
     * @return array<string, array{0: string, 1: callable}>
     */
    public static function endpoints(): array
    {
        return [
            'get' => ['read tasks', fn($c) => $c->getTask('1')],
            'search' => ['search tasks', fn($c) => $c->searchTasks([])],
            'create' => ['create tasks', fn($c) => $c->createTask(['title' => 'x', 'departmentId' => 1])],
            'update' => ['update tasks', fn($c) => $c->updateTask('1', ['title' => 'x'])],
            'delete' => ['delete tasks', fn($c) => $c->deleteTask('1')],
        ];
    }

    #[DataProvider('endpoints')]
    public function testTicketPermissionsDoNotGrantTaskAccess(string $action, callable $call): void
    {
        $this->useKey([
            'can_create_tickets' => true,
            'can_update_tickets' => true,
            'can_read_tickets' => true,
            'can_search_tickets' => true,
            'can_delete_tickets' => true,
            'can_reply_tickets' => true,
        ]);

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('API key not authorized to ' . $action);
        $call(new TaskApiController());
    }

    /**
     * @return array<string, array{0: string, 1: callable}>
     */
    public static function writeEndpoints(): array
    {
        return [
            'create' => ['can_create_tasks', fn($c) => $c->createTask(['title' => 'x', 'departmentId' => 1])],
            'update' => ['can_update_tasks', fn($c) => $c->updateTask('1', ['title' => 'x'])],
            'delete' => ['can_delete_tasks', fn($c) => $c->deleteTask('1')],
        ];
    }

    #[DataProvider('writeEndpoints')]
    public function testChangesAreRefusedWithoutTaskAgent(string $permission, callable $call): void
    {
        $this->useKey([$permission => true]);
        ApiEndpointsPlugin::$cached_config = ['task_agent' => ''];

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('Task changes are disabled');
        $call(new TaskApiController());
    }

    #[DataProvider('writeEndpoints')]
    public function testReplyAgentIsNotUsedForTasks(string $permission, callable $call): void
    {
        $this->useKey([$permission => true]);
        ApiEndpointsPlugin::$cached_config = ['reply_agent' => 'devadmin', 'task_agent' => ''];

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('Task changes are disabled');
        $call(new TaskApiController());
    }

    #[DataProvider('writeEndpoints')]
    public function testChangesAreRefusedForInactiveTaskAgent(string $permission, callable $call): void
    {
        $this->useKey([$permission => true]);
        Staff::$mockData['devadmin'] = new Staff(['id' => 7, 'name' => 'Dev Admin', 'active' => false]);

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('The configured task agent does not exist or is inactive');
        $call(new TaskApiController());
    }

    #[DataProvider('writeEndpoints')]
    public function testChangesAreRefusedForUnknownTaskAgent(string $permission, callable $call): void
    {
        $this->useKey([$permission => true]);
        ApiEndpointsPlugin::$cached_config = ['task_agent' => 'nobody'];

        $this->expectException(ForbiddenException::class);
        $call(new TaskApiController());
    }

    public function testUpdatePermissionDoesNotAllowDelete(): void
    {
        $this->useKey(['can_update_tasks' => true, 'can_create_tasks' => true]);

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('API key not authorized to delete tasks');
        (new TaskApiController())->deleteTask('1');
    }

    public function testTaskAgentDoesNotEnableCustomerReplies(): void
    {
        $this->useKey(['can_reply_tickets' => true]);
        ApiEndpointsPlugin::$cached_config = ['task_agent' => 'devadmin', 'reply_agent' => ''];
        Ticket::$mockDataByNumber['781258'] = new Ticket(['id' => 1, 'number' => '781258', 'subject' => 'x']);

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('Customer replies are disabled');
        (new ReplyApiController())->reply('781258', ['response' => 'Hallo']);
    }

    public function testSearchFallsBackToReadPermission(): void
    {
        $checker = PermissionChecker::getInstance();

        $this->assertTrue($checker->has(new API(['key' => 'k', 'can_read_tasks' => true]), Permission::SearchTasks));
        $this->assertFalse($checker->has(new API(['key' => 'k', 'can_read_tasks' => true]), Permission::UpdateTasks));
        $this->assertFalse($checker->has(new API(['key' => 'k', 'can_search_tasks' => true]), Permission::ReadTasks));
    }

    #[DataProvider('endpoints')]
    public function testEveryEndpointNeedsAValidKey(string $action, callable $call): void
    {
        $this->expectException(UnauthorizedException::class);
        $call(new TaskApiController());
    }
}
