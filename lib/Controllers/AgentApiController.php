<?php

declare(strict_types=1);

namespace ApiEndpoints\Controllers;

require_once __DIR__ . '/ExtendedTicketApiController.php';
require_once __DIR__ . '/../Enums/Permission.php';
require_once __DIR__ . '/../Exceptions.php';
require_once __DIR__ . '/../Services/PermissionChecker.php';

use ApiEndpoints\Enums\Permission;
use ApiEndpoints\Exceptions\ForbiddenException;
use ApiEndpoints\Exceptions\UnauthorizedException;
use ApiEndpoints\Services\PermissionChecker;
use ApiEndpointsPlugin;
use Staff;

/**
 * Base of the reply, task and knowledge base controllers
 *
 * Checks the API key as the ticket controller does (API Key Wildcard plugin
 * included) and looks up the agent that a plugin setting names.
 */
abstract class AgentApiController extends ExtendedTicketApiController
{
    /**
     * Authenticate the request and require a permission
     *
     * Every endpoint method calls this first. The routes with a body call it
     * once more before they read the body, so a request without a valid key
     * is answered 401 whatever its body is.
     *
     * @throws UnauthorizedException Without a valid key
     * @throws ForbiddenException If the key lacks the permission
     */
    public function authorize(Permission $permission): void
    {
        PermissionChecker::getInstance()->require($this->requireKey(), $permission);
    }

    /**
     * Active agent stored (as username) in a plugin setting
     *
     * @param string $setting Key of the setting
     * @param string $disabled Message when no agent is set
     * @param string $unusable Message when the agent does not exist or is inactive
     * @throws ForbiddenException If the setting is empty or the agent unusable
     */
    protected function configuredAgent(string $setting, string $disabled, string $unusable): Staff
    {
        $configured = '';
        if (class_exists('ApiEndpointsPlugin') && is_array(ApiEndpointsPlugin::$cached_config)) {
            $configured = trim((string)(ApiEndpointsPlugin::$cached_config[$setting] ?? ''));
        }
        if ($configured === '') {
            throw new ForbiddenException($disabled);
        }

        $staff = Staff::lookup($configured);
        if (!$staff || !$staff->isActive()) {
            throw new ForbiddenException($unusable);
        }

        return $staff;
    }
}
