<?php

/**
 * @copyright Copyright (c) 2022 Arawa
 *
 * @author 2021 Cyrille Bollu <cyrille@bollu.be>
 * @license GNU AGPL version 3 or any later version
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 */

namespace OCA\Workspace\AppInfo;

use OCA\Workspace\Db\SpaceMapper;
use OCA\Workspace\Group\GroupBackend;
use OCA\Workspace\Listener\RestrictAppToManagerGroupsListener;
use OCA\Workspace\Middleware\DuplicateSpacenameMiddleware;
use OCA\Workspace\Middleware\GeneralManagerAccessMiddleware;
use OCA\Workspace\Middleware\IsGeneralManagerMiddleware;
use OCA\Workspace\Middleware\IsSpaceAdminMiddleware;
use OCA\Workspace\Middleware\NotificationMiddleware;
use OCA\Workspace\Middleware\OCSMiddleware;
use OCA\Workspace\Middleware\RequireConnectedGroupInSpaceMiddleware;
use OCA\Workspace\Middleware\RequireExistingGroupMiddleware;
use OCA\Workspace\Middleware\RequireExistingSpaceMiddleware;
use OCA\Workspace\Middleware\RequireExistingUsersMiddleware;
use OCA\Workspace\Middleware\RequireGroupInSpaceMiddleware;
use OCA\Workspace\Middleware\SpaceIdNumberMiddleware;
use OCA\Workspace\Middleware\SpacenameForbiddenCharactersMiddleware;
use OCA\Workspace\Middleware\WorkspaceAccessControlMiddleware;
use OCA\Workspace\Middleware\WorkspaceManagerAccessMiddleware;
use OCA\Workspace\Middleware\WorkspaceMemberAccessMiddleware;
use OCA\Workspace\Service\SpaceService;
use OCA\Workspace\Service\UserService;
use OCP\App\Events\AppEnableEvent;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\AppFramework\Services\IAppConfig;
use OCP\AppFramework\Utility\IControllerMethodReflector;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\IUserSession;

class Application extends App implements IBootstrap {
	public const APP_ID = 'workspace';

	public function __construct(array $urlParams = []) {
		parent::__construct(self::APP_ID, $urlParams);
	}

	public function register(IRegistrationContext $context): void {

		$context->registerService(WorkspaceAccessControlMiddleware::class, function ($c) {
			return new WorkspaceAccessControlMiddleware(
				$c->query(IURLGenerator::class),
				$c->query(UserService::class),
				$c->query(IUserSession::class),
			);
		});

		$context->registerService(IsSpaceAdminMiddleware::class, function ($c) {
			return new IsSpaceAdminMiddleware(
				$c->query(IControllerMethodReflector::class),
				$c->query(IRequest::class),
				$c->query(UserService::class),
				$c->query(SpaceService::class)
			);
		});

		$context->registerService(IsGeneralManagerMiddleware::class, function ($c) {
			return new IsGeneralManagerMiddleware(
				$c->query(IControllerMethodReflector::class),
				$c->query(IRequest::class),
				$c->query(UserService::class)
			);
		});

		$context->registerMiddleware(OCSMiddleware::class);
		$context->registerMiddleware(SpaceIdNumberMiddleware::class);
		$context->registerMiddleware(WorkspaceAccessControlMiddleware::class); // Be careful, this middleware impacts all the routes of the app
		$context->registerMiddleware(IsSpaceAdminMiddleware::class);
		$context->registerMiddleware(IsGeneralManagerMiddleware::class);
		$context->registerMiddleware(GeneralManagerAccessMiddleware::class);
		$context->registerMiddleware(WorkspaceManagerAccessMiddleware::class);
		$context->registerMiddleware(WorkspaceMemberAccessMiddleware::class);
		$context->registerMiddleware(NotificationMiddleware::class);
		// After the access checks: only a manager of the workspace learns which
		// groups belong or are attached to it.
		$context->registerMiddleware(RequireGroupInSpaceMiddleware::class);
		$context->registerMiddleware(RequireConnectedGroupInSpaceMiddleware::class);
		$context->registerMiddleware(DuplicateSpacenameMiddleware::class);
		$context->registerMiddleware(SpacenameForbiddenCharactersMiddleware::class);
		// After the access checks: a user who may not see a workspace gets the
		// same answer whether it exists or not, never a "was not found" that
		// tells it does not.
		$context->registerMiddleware(RequireExistingSpaceMiddleware::class);
		$context->registerMiddleware(RequireExistingUsersMiddleware::class);
		$context->registerMiddleware(RequireExistingGroupMiddleware::class);

		$context->registerCapability(Capabilities::class);

		$context->registerEventListener(AppEnableEvent::class, RestrictAppToManagerGroupsListener::class);

		$container = $this->getContainer();

		$appConfig = $container->get(IAppConfig::class);
		$addedGroupDisabled = $appConfig->getAppValueBool('added_group_disabled', false);

		if (!$addedGroupDisabled) {
			$groupManager = $container->get(IGroupManager::class);
			$groupBackend = $container->get(GroupBackend::class);
			$groupManager->addBackend($groupBackend);
		}
	}

	public function boot(IBootContext $context): void {
		// Unexplained BUG with autoload. Keep this line
		$context->getAppContainer()->query(SpaceMapper::class);
	}
}
