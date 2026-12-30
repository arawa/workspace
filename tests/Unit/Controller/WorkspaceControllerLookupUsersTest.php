<?php

declare(strict_types=1);

/**
 * @copyright Copyright (c) 2026 Arawa
 *
 * @author 2026 Baptiste Fotia <baptiste.fotia@arawa.fr>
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
use OCA\Workspace\Service\Workspace\SpaceManager;
use OCA\Workspace\Service\Workspace\WorkspaceService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class WorkspaceControllerLookupUsersTest extends TestCase {

	private MockObject&WorkspaceService $workspaceService;
	private MockObject&SpaceManager $spaceManager;

	private WorkspaceController $controller;

	public function setUp(): void {
		parent::setUp();

		$this->workspaceService = $this->createMock(WorkspaceService::class);
		$this->spaceManager = $this->createMock(SpaceManager::class);

		// Built from the constructor's signature, so that this test does not
		// depend on the controller's other dependencies.
		$arguments = array_map(
			fn (\ReflectionParameter $parameter) => match ($parameter->getName()) {
				'workspaceService' => $this->workspaceService,
				'spaceManager' => $this->spaceManager,
				'AppName' => 'workspace',
				default => $this->createMock($parameter->getType()->getName()),
			},
			(new \ReflectionMethod(WorkspaceController::class, '__construct'))->getParameters()
		);

		$this->controller = new WorkspaceController(...$arguments);
	}

	public function testSearchesWithTheWorkspaceLoadedFromTheRoute(): void {
		$space = [
			'id' => 3,
			'groups' => [
				'SPACE-GE-3' => [],
				'SPACE-U-3' => [],
			],
		];

		$this->spaceManager
			->expects($this->once())
			->method('get')
			->with(3)
			->willReturn($space);

		$this->workspaceService
			->expects($this->once())
			->method('autoComplete')
			->with('alice', $space)
			->willReturn([['uid' => 'alice']]);

		$response = $this->controller->lookupUsers('alice', 3);

		$this->assertSame([['uid' => 'alice']], $response->getData());
	}

	public function testLookupUsersNoLongerTakesAWorkspaceFromTheRequest(): void {
		$parameters = array_map(
			fn (\ReflectionParameter $parameter) => $parameter->getName(),
			(new \ReflectionMethod(WorkspaceController::class, 'lookupUsers'))->getParameters()
		);

		$this->assertSame(['term', 'spaceId'], $parameters);
	}

	public function testLookupUsersRequiresAManagerOfTheWorkspace(): void {
		$docComment = (new \ReflectionMethod(WorkspaceController::class, 'lookupUsers'))->getDocComment();

		$this->assertStringContainsString('@SpaceAdminRequired', $docComment);
	}
}
