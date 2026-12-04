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

namespace OCA\Workspace\Tests\Unit\Service\Group;

use OCA\Workspace\Db\Space;
use OCA\Workspace\Exceptions\CreateGroupException;
use OCA\Workspace\Service\Group\UserGroup;
use OCA\Workspace\Service\Group\WorkspaceManagerGroup;
use OCP\AppFramework\Http;
use OCP\AppFramework\Services\IAppConfig;
use OCP\IGroup;
use OCP\IGroupManager;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * A new workspace must never adopt a group that already carries its id:
 * IGroupManager::createGroup() returns such a group as it is, members included.
 */
class WorkspaceGroupsCreateTest extends TestCase {

	private MockObject&IGroupManager $groupManager;
	private MockObject&IAppConfig $appConfig;

	public function setUp(): void {
		parent::setUp();

		$this->groupManager = $this->createMock(IGroupManager::class);
		$this->appConfig = $this->createMock(IAppConfig::class);
	}

	private function space(int $id): Space {
		$space = new Space();
		$space->setId($id);
		$space->setSpaceName("Espace0{$id}");

		return $space;
	}

	/**
	 * @return array<string, array{class-string, string}>
	 */
	public static function workspaceGroupProvider(): array {
		return [
			'manager group' => [WorkspaceManagerGroup::class, 'SPACE-GE-4'],
			'user group' => [UserGroup::class, 'SPACE-U-4'],
		];
	}

	/**
	 * @dataProvider workspaceGroupProvider
	 * @param class-string $class
	 */
	public function testRefusesAGroupThatAlreadyExists(string $class, string $gid): void {
		$this->groupManager
			->method('groupExists')
			->with($gid)
			->willReturn(true);

		$this->groupManager
			->expects($this->never())
			->method('createGroup');

		$this->expectException(CreateGroupException::class);
		$this->expectExceptionCode(Http::STATUS_CONFLICT);

		(new $class($this->groupManager, $this->appConfig))->create($this->space(4));
	}

	/**
	 * @dataProvider workspaceGroupProvider
	 * @param class-string $class
	 */
	public function testCreatesTheGroupWhenItIsFree(string $class, string $gid): void {
		$group = $this->createMock(IGroup::class);

		$this->groupManager
			->method('groupExists')
			->with($gid)
			->willReturn(false);

		$this->groupManager
			->expects($this->once())
			->method('createGroup')
			->with($gid)
			->willReturn($group);

		$group
			->expects($this->once())
			->method('setDisplayName');

		$created = (new $class($this->groupManager, $this->appConfig))->create($this->space(4));

		$this->assertSame($group, $created);
	}
}
