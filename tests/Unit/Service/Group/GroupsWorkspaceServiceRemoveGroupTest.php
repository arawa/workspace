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

namespace OCA\Workspace\Tests\Unit\Service\Group;

use OCA\Workspace\Exceptions\GroupException;
use OCA\Workspace\Service\Group\GroupsWorkspaceService;
use OCA\Workspace\Service\Group\UserGroup;
use OCA\Workspace\Service\Group\WorkspaceManagerGroup;
use OCP\AppFramework\Http;
use OCP\AppFramework\Services\IAppConfig;
use OCP\IGroup;
use OCP\IGroupManager;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class GroupsWorkspaceServiceRemoveGroupTest extends TestCase {

	private GroupsWorkspaceService $service;

	public function setUp(): void {
		parent::setUp();

		$groupManager = $this->createMock(IGroupManager::class);
		$appConfig = $this->createMock(IAppConfig::class);

		$this->service = new GroupsWorkspaceService(
			$groupManager,
			new WorkspaceManagerGroup($groupManager, $appConfig),
			new UserGroup($groupManager, $appConfig),
		);
	}

	private function mockGroup(string $gid): IGroup&MockObject {
		$group = $this->createMock(IGroup::class);
		$group->method('getGID')->willReturn($gid);

		return $group;
	}

	/**
	 * @dataProvider protectedGidProvider
	 */
	public function testItRefusesToRemoveAnEssentialGroup(string $gid): void {
		$group = $this->mockGroup($gid);
		$group->expects($this->never())->method('delete');

		try {
			$this->service->removeGroup($group);
			$this->fail("The {$gid} group must not be removable.");
		} catch (GroupException $e) {
			$this->assertSame(Http::STATUS_FORBIDDEN, $e->getCode());
		}
	}

	public static function protectedGidProvider(): array {
		return [
			'the user group of a workspace' => ['SPACE-U-1'],
			'the manager group of a workspace' => ['SPACE-GE-1'],
			'the user group of another workspace' => ['SPACE-U-42'],
			'the General Managers' => ['GeneralManager'],
			'the Workspaces Managers' => ['WorkspacesManagers'],
		];
	}

	public function testItRemovesASubgroup(): void {
		$group = $this->mockGroup('SPACE-G-HR-1');
		$group->expects($this->once())->method('delete');

		$this->service->removeGroup($group);
	}
}
