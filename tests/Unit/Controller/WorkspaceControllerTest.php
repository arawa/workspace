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
use OCA\Workspace\Db\Space;
use OCA\Workspace\Db\SpaceMapper;
use OCA\Workspace\Exceptions\GroupFolderFunctionException;
use OCA\Workspace\Folder\RootFolder;
use OCA\Workspace\Group\Admin\AdminUserGroup;
use OCA\Workspace\Helper\GroupfolderHelper;
use OCA\Workspace\Service\Formatter\WorkspaceFormatter;
use OCA\Workspace\Service\User\UserFormatter;
use OCA\Workspace\Service\UserService;
use OCA\Workspace\Service\WorkspaceService;
use OCA\Workspace\Space\SpaceManager;
use OCP\AppFramework\Http;
use OCP\AppFramework\Services\IAppConfig;
use OCP\IGroup;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserManager;
use OCP\IUserSession;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class WorkspaceControllerTest extends TestCase {

	private MockObject&IRequest $request;
	private MockObject&GroupfolderHelper $folderHelper;
	private MockObject&IGroupManager $groupManager;
	private MockObject&RootFolder $rootFolder;
	private MockObject&IUserManager $userManager;
	private MockObject&LoggerInterface $logger;
	private MockObject&IUserSession $userSession;
	private MockObject&SpaceMapper $spaceMapper;
	private MockObject&UserService $userService;
	private MockObject&WorkspaceFormatter $workspaceFormatter;
	private MockObject&WorkspaceService $workspaceService;
	private MockObject&UserFormatter $userFormatter;
	private MockObject&SpaceManager $spaceManager;
	private MockObject&IAppConfig $appConfig;
	private MockObject&AdminUserGroup $adminUserGroup;

	private WorkspaceController $controller;

	private const ROOT_STORAGE_ID = 2;

	public function setUp(): void {
		parent::setUp();

		$this->request = $this->createMock(IRequest::class);
		$this->folderHelper = $this->createMock(GroupfolderHelper::class);
		$this->groupManager = $this->createMock(IGroupManager::class);
		$this->rootFolder = $this->createMock(RootFolder::class);
		$this->userManager = $this->createMock(IUserManager::class);
		$this->logger = $this->createMock(LoggerInterface::class);
		$this->userSession = $this->createMock(IUserSession::class);
		$this->spaceMapper = $this->createMock(SpaceMapper::class);
		$this->userService = $this->createMock(UserService::class);
		$this->workspaceFormatter = $this->createMock(WorkspaceFormatter::class);
		$this->workspaceService = $this->createMock(WorkspaceService::class);
		$this->userFormatter = $this->createMock(UserFormatter::class);
		$this->spaceManager = $this->createMock(SpaceManager::class);
		$this->appConfig = $this->createMock(IAppConfig::class);
		$this->adminUserGroup = $this->createMock(AdminUserGroup::class);

		$this->rootFolder
			->expects($this->any())
			->method('getRootFolderStorageId')
			->willReturn(self::ROOT_STORAGE_ID)
		;

		$this->controller = new WorkspaceController(
			$this->request,
			$this->folderHelper,
			$this->groupManager,
			$this->rootFolder,
			$this->userManager,
			$this->logger,
			$this->userSession,
			$this->spaceMapper,
			$this->userService,
			$this->workspaceFormatter,
			$this->workspaceService,
			$this->userFormatter,
			$this->spaceManager,
			$this->appConfig,
			$this->adminUserGroup,
			'workspace'
		);
	}

	/**
	 * Mocks what changeUserRole() touches for the workspace 2: the user, the
	 * workspace's manager group and the app's WorkspacesManagers group.
	 *
	 * @return array{0: IUser&MockObject, 1: IGroup&MockObject, 2: IGroup&MockObject}
	 */
	private function mockRoleChange(bool $isManager): array {
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('user01');
		$this->userManager->method('get')->with('user01')->willReturn($user);

		$managerGroup = $this->createMock(IGroup::class);
		$managerGroup->method('inGroup')->with($user)->willReturn($isManager);

		$workspacesManagers = $this->createMock(IGroup::class);

		$this->groupManager
			->method('get')
			->willReturnMap([
				['SPACE-GE-2', $managerGroup],
				['WorkspacesManagers', $workspacesManagers],
			])
		;

		$this->spaceManager
			->method('get')
			->with(2)
			->willReturn([
				'id' => 2,
				'groups' => ['SPACE-GE-2' => [], 'SPACE-U-2' => [], 'SPACE-G-HR-2' => []],
				'added_groups' => (object)['Marketing' => []],
			])
		;

		return [$user, $managerGroup, $workspacesManagers];
	}

	private function mockMembership(bool $isMember): void {
		$this->userService
			->method('isMemberOfSpace')
			->with($this->isInstanceOf(IUser::class), $this->callback(fn (array $space) => $space['id'] === 2))
			->willReturn($isMember)
		;
	}

	public function testFindAllFormatsEachWorkspaceFromASingleGroupfoldersFetch(): void {
		$this->userService->method('isUserGeneralAdmin')->willReturn(true);
		$workspace = ['id' => 1, 'groupfolder_id' => 10, 'name' => 'Espace01'];
		$this->workspaceService->method('getAll')->willReturn([$workspace]);

		$folder = $this->createMock('OCA\GroupFolders\Folder\FolderWithMappingsAndCache');
		$folder->method('toArray')->willReturn(['id' => 10, 'size' => 0]);

		$this->folderHelper->expects($this->once())->method('getAllFoldersWithSize')->willReturn([10 => $folder]);
		$this->folderHelper->expects($this->never())->method('getFolder');

		$this->workspaceFormatter
			->expects($this->once())
			->method('format')
			->with($workspace, ['id' => 10, 'size' => 0])
			->willReturn(['name' => 'Espace01'])
		;

		$response = $this->controller->findAll();

		$this->assertSame(['Espace01' => ['name' => 'Espace01']], $response->getData());
	}

	public function testFindAllScopesTheWorkspacesToTheUserWhenNotGeneralManager(): void {
		$this->userService->method('isUserGeneralAdmin')->willReturn(false);
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('user01');
		$this->userSession->method('getUser')->willReturn($user);

		$this->workspaceService
			->expects($this->once())
			->method('getAll')
			->with(null, null, null, 'user01')
			->willReturn([])
		;
		$this->folderHelper->method('getAllFoldersWithSize')->willReturn([]);

		$this->assertSame([], $this->controller->findAll()->getData());
	}

	public function testFindAllSkipsAndLogsAWorkspaceWhoseGroupfolderIsMissing(): void {
		$this->userService->method('isUserGeneralAdmin')->willReturn(true);
		$this->workspaceService->method('getAll')->willReturn([
			['id' => 1, 'groupfolder_id' => 10, 'name' => 'Espace01'],
		]);
		$this->folderHelper->method('getAllFoldersWithSize')->willReturn([]);

		$this->logger->expects($this->once())->method('warning')->with($this->stringContains('Espace01'));
		$this->workspaceFormatter->expects($this->never())->method('format');

		$this->assertSame([], $this->controller->findAll()->getData());
	}

	public function testFindAllLetTheGroupfolderFailureThrough(): void {
		$this->userService->method('isUserGeneralAdmin')->willReturn(true);
		$this->workspaceService->method('getAll')->willReturn([
			['id' => 1, 'groupfolder_id' => 10, 'name' => 'Espace01'],
		]);
		$this->folderHelper->method('getAllFoldersWithSize')->willThrowException(new GroupFolderFunctionException('boom'));

		$this->expectException(GroupFolderFunctionException::class);

		$this->controller->findAll();
	}

	public function testChangeUserRolePromotesAMemberOfTheWorkspaceOfTheRoute(): void {
		[$user, $managerGroup, $workspacesManagers] = $this->mockRoleChange(false);
		$this->mockMembership(true);

		$managerGroup->expects($this->once())->method('addUser')->with($user);
		$workspacesManagers->expects($this->once())->method('addUser')->with($user);

		$actual = $this->controller->changeUserRole(2, 'user01');

		$this->assertSame(Http::STATUS_OK, $actual->getStatus());
	}

	public function testChangeUserRoleRefusesToPromoteANonMember(): void {
		[, $managerGroup, $workspacesManagers] = $this->mockRoleChange(false);
		$this->mockMembership(false);

		$managerGroup->expects($this->never())->method('addUser');
		$workspacesManagers->expects($this->never())->method('addUser');

		$actual = $this->controller->changeUserRole(2, 'user01');

		$this->assertSame(Http::STATUS_FORBIDDEN, $actual->getStatus());
	}

	public function testChangeUserRoleDemotesAManagerOfTheWorkspaceOfTheRoute(): void {
		[$user, $managerGroup] = $this->mockRoleChange(true);

		$managerGroup->expects($this->once())->method('removeUser')->with($user);
		$managerGroup->expects($this->never())->method('addUser');

		$this->userService->method('canRemoveWorkspaceManagers')->with($user)->willReturn(true);
		$this->adminUserGroup->expects($this->once())->method('removeUser')->with($user);

		$actual = $this->controller->changeUserRole(2, 'user01');

		$this->assertSame(Http::STATUS_OK, $actual->getStatus());
	}

	public function testChangeUserRoleAnswersNotFoundForAnUnknownUser(): void {
		$this->userManager->method('get')->willReturn(null);
		$this->groupManager->method('get')->willReturn($this->createMock(IGroup::class));

		$actual = $this->controller->changeUserRole(2, 'nobody');

		$this->assertSame(Http::STATUS_NOT_FOUND, $actual->getStatus());
	}

	public function testChangeUserRoleDoesNotPromoteWhenTheWorkspacesManagersGroupIsMissing(): void {
		// Nothing must be changed, not even the workspace's manager group.
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('user01');
		$this->userManager->method('get')->with('user01')->willReturn($user);

		$managerGroup = $this->createMock(IGroup::class);
		$managerGroup->method('inGroup')->willReturn(false);
		$managerGroup->expects($this->never())->method('addUser');

		$this->groupManager
			->method('get')
			->willReturnMap([
				['SPACE-GE-2', $managerGroup],
				['WorkspacesManagers', null],
			])
		;

		$this->spaceManager->method('get')->willReturn(['id' => 2, 'groups' => ['SPACE-U-2' => []], 'added_groups' => (object)[]]);
		$this->mockMembership(true);

		$this->logger->expects($this->once())->method('error');

		$actual = $this->controller->changeUserRole(2, 'user01');

		$this->assertSame(Http::STATUS_NOT_FOUND, $actual->getStatus());
	}

	public function testChangeUserRoleDoesNotFailWhenTheUserIsAlreadyInWorkspacesManagers(): void {
		// A manager of another workspace already is in WorkspacesManagers.
		[$user, $managerGroup, $workspacesManagers] = $this->mockRoleChange(false);
		$this->mockMembership(true);

		$workspacesManagers->method('inGroup')->with($user)->willReturn(true);
		$managerGroup->expects($this->once())->method('addUser')->with($user);
		$workspacesManagers->expects($this->once())->method('addUser')->with($user);

		$actual = $this->controller->changeUserRole(2, 'user01');

		$this->assertSame(Http::STATUS_OK, $actual->getStatus());
	}

	/**
	 * @param array<int, string[]> $uidsBySpaceId the uids of the manager group of each workspace
	 */
	private function mockManagers(array $uidsBySpaceId): void {
		$this->groupManager
			->method('get')
			->willReturnCallback(function (string $gid) use ($uidsBySpaceId) {
				$group = $this->createMock(IGroup::class);
				// Like IGroup::getUsers(): keyed by uid
				$users = [];
				foreach ($uidsBySpaceId[(int)substr($gid, strlen('SPACE-GE-'))] as $uid) {
					$user = $this->createMock(IUser::class);
					$user->method('getUID')->willReturn($uid);
					$user->method('getDisplayName')->willReturn(ucfirst($uid));
					$users[$uid] = $user;
				}
				$group->method('getUsers')->willReturn($users);

				return $group;
			})
		;
	}

	private function space(int $id): Space {
		$space = new Space();
		$space->setSpaceId($id);

		return $space;
	}

	public function testFindManagersReturnsTheManagersKeyedByWorkspaceId(): void {
		$this->userService->method('isUserGeneralAdmin')->willReturn(true);
		$this->userService->expects($this->never())->method('filterMemberSpaceIds');
		$this->spaceMapper->method('findAll')->with(null, null, null, null, [1, 2])->willReturn([$this->space(1), $this->space(2)]);

		$this->mockManagers([1 => ['alice', 'bob'], 2 => []]);

		$this->folderHelper->expects($this->never())->method('getFolder');
		$this->userFormatter->expects($this->never())->method('formatUsers');

		$actual = $this->controller->findManagers('1,2');

		$this->assertEquals(Http::STATUS_OK, $actual->getStatus());
		$this->assertSame(
			'{"1":[{"uid":"alice","name":"Alice"},{"uid":"bob","name":"Bob"}],"2":[]}',
			json_encode($actual->getData())
		);
	}

	public function testFindManagersLoadsTheWorkspacesWithASingleQuery(): void {
		$this->userService->method('isUserGeneralAdmin')->willReturn(true);
		$this->spaceMapper->expects($this->once())->method('findAll')->with(null, null, null, null, [1, 3])->willReturn([$this->space(1)]);
		$this->spaceMapper->expects($this->never())->method('find');
		$this->mockManagers([1 => ['alice']]);

		$actual = $this->controller->findManagers('1,1,3');

		$this->assertEquals([1 => [['uid' => 'alice', 'name' => 'Alice']]], $actual->getData());
	}

	public function testFindManagersAsksOnlyForTheWorkspacesTheUserIsMemberOf(): void {
		$this->userService->method('isUserGeneralAdmin')->willReturn(false);
		$this->userService->expects($this->once())->method('filterMemberSpaceIds')->with([1, 2])->willReturn([1]);
		$this->spaceMapper->expects($this->once())->method('findAll')->with(null, null, null, null, [1])->willReturn([$this->space(1)]);
		$this->mockManagers([1 => ['alice']]);

		$actual = $this->controller->findManagers('1,2');

		$this->assertEquals([1 => [['uid' => 'alice', 'name' => 'Alice']]], $actual->getData());
	}

	public function testFindManagersDoesNotQueryWhenTheUserSeesNoWorkspace(): void {
		$this->userService->method('isUserGeneralAdmin')->willReturn(false);
		$this->userService->method('filterMemberSpaceIds')->willReturn([]);
		$this->spaceMapper->expects($this->never())->method('findAll');

		$actual = $this->controller->findManagers('1,2');

		$this->assertEquals(Http::STATUS_OK, $actual->getStatus());
		$this->assertEquals([], $actual->getData());
	}

	public function testFindManagersRejectsAnIdThatIsNotANumber(): void {
		$this->spaceMapper->expects($this->never())->method('findAll');

		$actual = $this->controller->findManagers('1,abc');

		$this->assertEquals(Http::STATUS_BAD_REQUEST, $actual->getStatus());
	}

	public function testFindManagersRejectsTooManyIds(): void {
		$this->spaceMapper->expects($this->never())->method('findAll');

		$actual = $this->controller->findManagers(implode(',', range(1, 101)));

		$this->assertEquals(Http::STATUS_BAD_REQUEST, $actual->getStatus());
	}

	private function mockAdminsRequest(array $groupfolderGroups): void {
		$this->spaceMapper->method('find')->willReturn($this->createMock(Space::class));
		$folder = $this->createMock('OCA\GroupFolders\Folder\FolderWithMappingsAndCache');
		$folder->method('toArray')->willReturn(['id' => 1, 'groups' => $groupfolderGroups]);
		$this->folderHelper->method('getFolder')->willReturn($folder);
		$this->mockManagers([1 => ['alice']]);
	}

	public function testGetAdminsFormatsTheManagersOfTheGroupfolder(): void {
		$this->mockAdminsRequest(['SPACE-GE-1' => 31, 'SPACE-U-1' => 31]);

		$this->userFormatter
			->expects($this->once())
			->method('formatUsers')
			->with($this->callback(fn (array $users) => array_keys($users) === ['alice']))
			->willReturn(['alice' => ['uid' => 'alice']])
		;

		$actual = $this->controller->getAdmins(1);

		$this->assertEquals(['alice' => ['uid' => 'alice']], $actual->getData());
	}

	public function testGetAdminsIgnoresAManagerGroupDetachedFromTheGroupfolder(): void {
		$this->mockAdminsRequest(['SPACE-U-1' => 31]);

		$this->userFormatter
			->expects($this->once())
			->method('formatUsers')
			->with([])
			->willReturn([])
		;

		$this->assertEquals([], $this->controller->getAdmins(1)->getData());
	}
}
