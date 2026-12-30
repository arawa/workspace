<?php

/**
 * @copyright Copyright (c) 2017 Arawa
 *
 * @author 2021 Baptiste Fotia <baptiste.fotia@arawa.fr>
 * @author 2021 Cyrille Bollu <cyrille@bollu.be>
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
use OCA\Workspace\Service\Group\ManagersWorkspace;
use OCA\Workspace\Service\Group\UserGroup;
use OCA\Workspace\Service\User\UserService;
use OCP\AppFramework\Services\IAppConfig;
use OCP\IGroup;
use OCP\IGroupManager;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class UserServiceTest extends TestCase {
	private MockObject&IGroupManager $groupManager;
	private MockObject&IUser $user;
	private MockObject&IUserSession $userSession;
	private MockObject&LoggerInterface $logger;
	private MockObject&ConnectedGroupsService $connectedGroupService;
	private MockObject&IURLGenerator $urlGenerator;
	private MockObject&UserGroup $userGroup;
	private MockObject&GroupFoldersGroupsMapper $groupfoldersGroupsMapper;
	private MockObject&IAppConfig $appConfig;

	public function setUp(): void {
		$this->groupManager = $this->createMock(IGroupManager::class);
		$this->logger = $this->createMock(LoggerInterface::class);
		$this->connectedGroupService = $this->createMock(ConnectedGroupsService::class);
		$this->urlGenerator = $this->createMock(IURLGenerator::class);
		$this->userGroup = $this->createMock(UserGroup::class);
		$this->groupfoldersGroupsMapper = $this->createMock(GroupFoldersGroupsMapper::class);
		$this->appConfig = $this->createMock(IAppConfig::class);

		// Sets up the user'session
		$this->userSession = $this->createMock(IUserSession::class);
		$this->user = $this->createTestUser('John Doe', 'John Doe', 'john@acme.org');
		$this->userSession->expects($this->any())
			->method('getUser')
			->willReturn($this->user);
	}

	private function createTestUser($id, $name, $email): MockObject&IUser {
		$mockUser = $this->createMock(IUser::class);
		$mockUser->expects($this->any())
			->method('getUID')
			->will($this->returnValue($id));
		$mockUser->expects($this->any())
			->method('getDisplayName')
			->will($this->returnValue($name));
		$mockUser->expects($this->any())
			->method('getEMailAddress')
			->willReturn($email);
		return $mockUser;
	}

	private function createTestGroup($id, $name, $users): MockObject&IGroup {
		$mockGroup = $this->createMock(IGroup::class);
		$mockGroup->expects($this->any())
			->method('getGID')
			->will($this->returnValue($id));
		$mockGroup->expects($this->any())
			->method('getDisplayName')
			->will($this->returnValue($name));
		$mockGroup->expects($this->any())
			->method('getUsers')
			->willReturn($users);
		return $mockGroup;
	}

	/**
	 * This test makes sure that the isUserGeneralAdmin() method return true
	 * when user is a general manager
	 */
	public function testIsUserGeneralAdmin(): void {
		// Let's say user is in General manager group
		$this->groupManager->expects($this->once())
			->method('isInGroup')
			->with($this->user->getUID(), ManagersWorkspace::GENERAL_MANAGER)
			->willReturn(true);

		$this->userSession->expects($this->once())
			->method('getUser')
			->with()
			->willReturn($this->user);

		// Instantiates our service
		$userService = new UserService(
			$this->groupManager,
			$this->userSession,
			$this->logger,
			$this->connectedGroupService,
			$this->urlGenerator,
			$this->userGroup,
			$this->groupfoldersGroupsMapper,
			$this->appConfig);

		// Runs the method to be tested
		$result = $userService->isUserGeneralAdmin();

		$this->assertEquals(true, $result);
	}

	/**
	 * This test makes sure that the isUserGeneralAdmin() method return false
	 * when user is not a general manager
	 */
	public function testIsNotUserGeneralAdmin(): void {
		// Let's say user is in General manager group
		$this->groupManager->expects($this->once())
			->method('isInGroup')
			->with($this->user->getUID(), ManagersWorkspace::GENERAL_MANAGER)
			->willReturn(false);

		$this->userSession->expects($this->once())
			->method('getUser')
			->with()
			->willReturn($this->user);

		// Instantiates our service
		$userService = new UserService(
			$this->groupManager,
			$this->userSession,
			$this->logger,
			$this->connectedGroupService,
			$this->urlGenerator,
			$this->userGroup,
			$this->groupfoldersGroupsMapper,
			$this->appConfig);
		// Runs the method to be tested
		$result = $userService->isUserGeneralAdmin();

		$this->assertEquals(false, $result);
	}

	/**
	 * This test makes sure that the isSpaceManager() method return true when user
	 * is a space manager
	 */
	public function testIsSpaceManager(): void {
		$this->userSession->expects($this->once())
			->method('getUser')
			->with()
			->willReturn($this->user)
		;

		$this->groupManager->expects($this->once())
			->method('isInGroup')
			->with($this->user->getUID(), 'WorkspacesManagers')
			->willReturn(true)
		;

		// Instantiates our service
		$userService = new UserService(
			$this->groupManager,
			$this->userSession,
			$this->logger,
			$this->connectedGroupService,
			$this->urlGenerator,
			$this->userGroup,
			$this->groupfoldersGroupsMapper,
			$this->appConfig);

		// Runs the method to be tested
		$result = $userService->isSpaceManager();

		$this->assertEquals(true, $result);
	}

	/**
	 * This test makes sure that the isSpaceManager() method return false when user
	 * is not a space manager
	 */
	public function testIsNotSpaceManager(): void {
		$this->userSession->expects($this->once())
			->method('getUser')
			->with()
			->willReturn($this->user)
		;

		$this->groupManager->expects($this->once())
			->method('isInGroup')
			->with($this->user->getUID(), 'WorkspacesManagers')
			->willReturn(false)
		;

		// Instantiates our service
		$userService = new UserService(
			$this->groupManager,
			$this->userSession,
			$this->logger,
			$this->connectedGroupService,
			$this->urlGenerator,
			$this->userGroup,
			$this->groupfoldersGroupsMapper,
			$this->appConfig);

		// Runs the method to be tested
		$result = $userService->isSpaceManager();

		$this->assertEquals(false, $result);
	}

	/**
	 * This test makes sure that the isSpaceManagerOfSpace() method return true when user
	 * is manager of a space
	 */
	public function testIsNotSpaceManagerOfSpace(): void {
		// Let's say user is manager of the space
		$group = $this->createTestGroup('SPACE-GE-1', 'GE-Test', [$this->user]);
		$this->groupManager->expects($this->once())
			->method('isInGroup')
			->with($this->user->getUID(), $group->getGID())
			->willReturn(true);

		$this->userSession->expects($this->once())
			->method('getUser')
			->with()
			->willReturn($this->user);

		// Instantiates our service
		$userService = new UserService(
			$this->groupManager,
			$this->userSession,
			$this->logger,
			$this->connectedGroupService,
			$this->urlGenerator,
			$this->userGroup,
			$this->groupfoldersGroupsMapper,
			$this->appConfig);

		// Runs the method to be tested
		$result = $userService->isSpaceManagerOfSpace([
			'id' => 1,
			'groupfolder_id' => 32,
			'name' => 'Foo',
			'color_code' => '#ffffff'
		]);

		$this->assertEquals(true, $result);
	}

	/**
	 * This test makes sure that the isSpaceManagerOfSpace() method return false when user
	 * is not manager of a space
	 */
	public function testIsSpaceManagerOfSpace(): void {
		// Let's say user is not manager of the space
		$group = $this->createTestGroup('SPACE-GE-1', 'GE-Test', []);
		$this->groupManager->expects($this->once())
			->method('isInGroup')
			->with($this->user->getUID(), $group->getGID())
			->willReturn(false);

		$this->userSession->expects($this->once())
			->method('getUser')
			->with()
			->willReturn($this->user);

		// Instantiates our service
		$userService = new UserService(
			$this->groupManager,
			$this->userSession,
			$this->logger,
			$this->connectedGroupService,
			$this->urlGenerator,
			$this->userGroup,
			$this->groupfoldersGroupsMapper,
			$this->appConfig);

		// Runs the method to be tested
		$result = $userService->isSpaceManagerOfSpace([
			'id' => 1,
			'groupfolder_id' => 32,
			'name' => 'Foo',
			'color_code' => '#ffffff'
		]);

		$this->assertEquals(false, $result);
	}

	/**
	 * occ commands run without a user session: formatting a workspace
	 * (WorkspaceFormatter) must not crash on a null user.
	 */
	public function testWithoutUserSession(): void {
		$userSession = $this->createMock(IUserSession::class);
		$userSession->method('getUser')->willReturn(null);

		$this->groupManager->expects($this->never())->method('isInGroup');

		$userService = new UserService(
			$this->groupManager,
			$userSession,
			$this->logger,
			$this->connectedGroupService,
			$this->urlGenerator,
			$this->userGroup,
			$this->groupfoldersGroupsMapper,
			$this->appConfig);

		$this->assertFalse($userService->isUserGeneralAdmin());
		$this->assertFalse($userService->isSpaceManagerOfSpace(['id' => 1]));
		$this->assertFalse($userService->isMemberOfSpace(1));
		$this->assertTrue($userService->isSimpleUserOfSpace(['id' => 1]));
	}

	/**
	 * isMemberOfSpace() tells whether the connected user is in the user group of the workspace.
	 */
	public function testIsMemberOfSpace(): void {
		foreach ([true, false] as $isMember) {
			$groupManager = $this->createMock(IGroupManager::class);
			$groupManager->expects($this->once())
				->method('isInGroup')
				->with($this->user->getUID(), 'SPACE-U-1')
				->willReturn($isMember);

			$userSession = $this->createMock(IUserSession::class);
			$userSession->method('getUser')->willReturn($this->user);

			$userService = new UserService(
				$groupManager,
				$userSession,
				$this->logger,
				$this->connectedGroupService,
				$this->urlGenerator,
				$this->userGroup,
				$this->groupfoldersGroupsMapper,
				$this->appConfig);

			$this->assertSame($isMember, $userService->isMemberOfSpace(1));
		}
	}

	private function userService(): UserService {
		return new UserService(
			$this->groupManager,
			$this->userSession,
			$this->logger,
			$this->connectedGroupService,
			$this->urlGenerator,
			$this->userGroup,
			$this->groupfoldersGroupsMapper,
			$this->appConfig,
		);
	}

	private function space(): array {
		return [
			'id' => 2,
			'groups' => ['SPACE-GE-2' => [], 'SPACE-U-2' => [], 'SPACE-G-HR-2' => []],
			'added_groups' => (object)['Marketing' => []],
		];
	}

	/**
	 * @param list<string> $memberOf
	 */
	private function mockMemberOf(array $memberOf): void {
		$this->groupManager
			->method('isInGroup')
			->willReturnCallback(fn (string $uid, string $gid) => in_array($gid, $memberOf, true))
		;
	}

	public function testIsInSpaceGroupsThroughItsUserGroup(): void {
		$this->mockMemberOf(['SPACE-U-2']);

		$this->assertTrue($this->userService()->isInSpaceGroups($this->user, $this->space()));
	}

	public function testIsInSpaceGroupsThroughAnAddedGroup(): void {
		// The interface promotes such a member before adding them to SPACE-U-2.
		$this->mockMemberOf(['Marketing']);

		$this->assertTrue($this->userService()->isInSpaceGroups($this->user, $this->space()));
	}

	public function testIsNotInSpaceGroupsWhenOnlyInOtherGroups(): void {
		$this->mockMemberOf(['SPACE-U-1', 'admin']);

		$this->assertFalse($this->userService()->isInSpaceGroups($this->user, $this->space()));
	}

	public function testIsNotInSpaceGroupsWithoutGroups(): void {
		$this->groupManager->expects($this->never())->method('isInGroup');

		$this->assertFalse($this->userService()->isInSpaceGroups($this->user, ['id' => 2]));
	}

	/**
	 * filterMemberSpaceIds() keeps the workspaces whose user group the connected user is in,
	 * with a single lookup of its groups.
	 */
	public function testFilterMemberSpaceIds(): void {
		$this->groupManager->expects($this->once())
			->method('getUserGroupIds')
			->with($this->user)
			->willReturn(['SPACE-U-1', 'SPACE-GE-2', 'SPACE-U-3', 'admin']);

		$this->assertSame([1, 3], $this->userService()->filterMemberSpaceIds([1, 2, 3, 4]));
	}
}
