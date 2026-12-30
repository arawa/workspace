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

namespace OCA\Workspace\Tests\Unit\Service\User;

use OCA\Workspace\Db\GroupFoldersGroupsMapper;
use OCA\Workspace\Service\Group\ConnectedGroupsService;
use OCA\Workspace\Service\Group\UserGroup;
use OCA\Workspace\Service\User\UserService;
use OCP\AppFramework\Services\IAppConfig;
use OCP\IGroupManager;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Kept in its own file, apart from UserServiceTest, so that it never conflicts
 * with the other fixes adding tests to that one.
 */
class UserServiceCanCreateWorkspaceTest extends TestCase {
	private MockObject&IGroupManager $groupManager;
	private MockObject&IUserSession $userSession;
	private MockObject&IAppConfig $appConfig;

	public function setUp(): void {
		parent::setUp();

		$this->groupManager = $this->createMock(IGroupManager::class);
		$this->userSession = $this->createMock(IUserSession::class);
		$this->appConfig = $this->createMock(IAppConfig::class);

		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('user01');
		$this->userSession->method('getUser')->willReturn($user);
	}

	private function userService(?IUserSession $userSession = null): UserService {
		return new UserService(
			$this->groupManager,
			$userSession ?? $this->userSession,
			$this->createMock(LoggerInterface::class),
			$this->createMock(ConnectedGroupsService::class),
			$this->createMock(IURLGenerator::class),
			$this->createMock(UserGroup::class),
			$this->createMock(GroupFoldersGroupsMapper::class),
			$this->appConfig,
		);
	}

	/**
	 * @dataProvider workspaceCreationProvider
	 * @param list<string> $memberOf
	 */
	public function testCanCreateWorkspace(array $memberOf, bool $wmCanCreate, bool $expected): void {
		$this->groupManager
			->method('isInGroup')
			->willReturnCallback(fn (string $uid, string $gid) => in_array($gid, $memberOf, true))
		;
		$this->appConfig
			->method('getAppValueBool')
			->with('allow_wm_workspace_creation', false)
			->willReturn($wmCanCreate)
		;

		$this->assertSame($expected, $this->userService()->canCreateWorkspace());
	}

	public static function workspaceCreationProvider(): array {
		return [
			'a General Manager' => [['GeneralManager'], false, true],
			'a Workspace Manager allowed to create' => [['WorkspacesManagers'], true, true],
			'a Workspace Manager not allowed to create' => [['WorkspacesManagers'], false, false],
			'a simple user, even with the setting on' => [['SPACE-U-1'], true, false],
		];
	}

	public function testCannotCreateWorkspaceWithoutUserSession(): void {
		$userSession = $this->createMock(IUserSession::class);
		$userSession->method('getUser')->willReturn(null);

		$this->assertFalse($this->userService($userSession)->canCreateWorkspace());
	}
}
