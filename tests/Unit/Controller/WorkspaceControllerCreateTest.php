<?php

declare(strict_types=1);

/**
 * @copyright Copyright (c) 2026 Arawa
 *
 * @author 2026 Baptiste Fotia <fotia.baptiste@hotmail.com>
 *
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

namespace OCA\Workspace\Tests\Unit\Controller;

use OCA\Workspace\Controller\WorkspaceController;
use OCA\Workspace\Service\User\UserService;
use OCA\Workspace\Service\Workspace\SpaceManager;
use OCP\AppFramework\Http;
use OCP\AppFramework\Services\IAppConfig;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Kept in its own file, apart from WorkspaceControllerTest, so that it never
 * conflicts with the other fixes adding tests to that one.
 *
 * The controller is built without its constructor on purpose: other fixes add
 * dependencies to it, and a test that listed them all would break as soon as
 * one of them is merged. Only what createWorkspace() uses is injected.
 */
class WorkspaceControllerCreateTest extends TestCase {
	private MockObject&UserService $userService;
	private MockObject&SpaceManager $spaceManager;

	private WorkspaceController $controller;

	public function setUp(): void {
		parent::setUp();

		$this->userService = $this->createMock(UserService::class);
		$this->spaceManager = $this->createMock(SpaceManager::class);

		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('user01');
		$userSession = $this->createMock(IUserSession::class);
		$userSession->method('getUser')->willReturn($user);

		$reflection = new \ReflectionClass(WorkspaceController::class);
		$this->controller = $reflection->newInstanceWithoutConstructor();

		foreach ([
			'userService' => $this->userService,
			'spaceManager' => $this->spaceManager,
			'userSession' => $userSession,
			'appConfig' => $this->createMock(IAppConfig::class),
		] as $property => $value) {
			$reflection->getProperty($property)->setValue($this->controller, $value);
		}
	}

	public function testCreateWorkspaceIsRefusedToAUserNotAllowedToCreate(): void {
		$this->userService->method('canCreateWorkspace')->willReturn(false);

		$this->spaceManager->expects($this->never())->method('create');

		$actual = $this->controller->createWorkspace('Espace99');

		$this->assertSame(Http::STATUS_FORBIDDEN, $actual->getStatus());
	}

	public function testCreateWorkspaceCreatesForAUserAllowedToCreate(): void {
		$this->userService->method('canCreateWorkspace')->willReturn(true);
		$this->userService->method('isSpaceManager')->willReturn(false);

		$this->spaceManager
			->expects($this->once())
			->method('create')
			->with('Espace99')
			->willReturn(['id' => 99, 'name' => 'Espace99'])
		;

		$actual = $this->controller->createWorkspace('Espace99');

		$this->assertSame(Http::STATUS_OK, $actual->getStatus());
		$this->assertSame(Http::STATUS_CREATED, $actual->getData()['statuscode']);
	}
}
