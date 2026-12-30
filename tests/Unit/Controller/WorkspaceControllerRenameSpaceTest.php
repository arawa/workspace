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
use OCA\Workspace\Exception\SpacenameExistException;
use OCA\Workspace\Service\Workspace\SpaceManager;
use OCP\AppFramework\Http;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Kept in its own file, apart from WorkspaceControllerTest, so that it never
 * conflicts with the other fixes adding tests to that one.
 *
 * The controller is built without its constructor on purpose: other fixes add
 * dependencies to it, and a test that listed them all would break as soon as
 * one of them is merged. Only what renameSpace() uses is injected.
 */
class WorkspaceControllerRenameSpaceTest extends TestCase {
	private MockObject&SpaceManager $spaceManager;

	private WorkspaceController $controller;

	public function setUp(): void {
		parent::setUp();

		$this->spaceManager = $this->createMock(SpaceManager::class);

		$reflection = new \ReflectionClass(WorkspaceController::class);
		$this->controller = $reflection->newInstanceWithoutConstructor();
		$reflection->getProperty('spaceManager')->setValue($this->controller, $this->spaceManager);
	}

	public function testRenameSpaceAlsoRenamesTheWorkspacesOwnGroups(): void {
		$space = ['id' => 1, 'name' => 'Espace01', 'groups' => []];
		$this->spaceManager->method('get')->with(1)->willReturn($space);

		$calls = [];
		$this->spaceManager
			->expects($this->once())
			->method('rename')
			->with(1, ' Espace02 ')
			->willReturnCallback(function () use (&$calls) {
				$calls[] = 'rename';
				return 'Espace02';
			})
		;
		$this->spaceManager
			->expects($this->once())
			->method('renameOwnGroups')
			// The workspace as it was, and its name as saved.
			->with($space, 'Espace02')
			->willReturnCallback(function () use (&$calls) {
				$calls[] = 'renameOwnGroups';
				return ['SPACE-U-1' => 'U-Espace02'];
			})
		;

		$actual = $this->controller->renameSpace(1, ' Espace02 ');

		$this->assertSame(['rename', 'renameOwnGroups'], $calls);
		$this->assertSame(Http::STATUS_NO_CONTENT, $actual->getData()['statuscode']);
		$this->assertSame('Espace02', $actual->getData()['space']);
		$this->assertSame(['SPACE-U-1' => 'U-Espace02'], $actual->getData()['groups']);
	}

	public function testRenameSpaceKeepsTheGroupsWhenTheWorkspaceCannotBeRenamed(): void {
		$this->spaceManager->method('get')->willReturn(['id' => 1, 'name' => 'Espace01', 'groups' => []]);
		$this->spaceManager->method('rename')->willThrowException(new SpacenameExistException());

		$this->spaceManager->expects($this->never())->method('renameOwnGroups');

		$this->expectException(SpacenameExistException::class);
		$this->controller->renameSpace(1, 'Espace02');
	}
}
