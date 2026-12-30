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
use OCA\Workspace\Exception\GroupFolderFunctionException;
use OCA\Workspace\Exception\NotFoundException;
use OCA\Workspace\Formatter\User\UserFormatter;
use OCA\Workspace\Formatter\Workspace\WorkspaceFormatter;
use OCA\Workspace\Helper\GroupfolderHelper;
use OCA\Workspace\Service\Group\AdminUserGroup;
use OCA\Workspace\Service\Group\ConnectedGroupsService;
use OCA\Workspace\Service\User\UserService;
use OCA\Workspace\Service\Workspace\RootFolder;
use OCA\Workspace\Service\Workspace\SpaceManager;
use OCA\Workspace\Service\Workspace\WorkspaceService;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Services\IAppConfig;
use OCP\IGroup;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IURLGenerator;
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
	private MockObject&IURLGenerator $urlGenerator;
	private MockObject&ConnectedGroupsService $connectedGroups;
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
		$this->urlGenerator = $this->createMock(IURLGenerator::class);
		$this->connectedGroups = $this->createMock(ConnectedGroupsService::class);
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
			$this->urlGenerator,
			$this->connectedGroups,
			$this->appConfig,
			$this->adminUserGroup,
			'workspace'
		);
	}

	private function workspace(int $id): array {
		return [
			'id' => $id,
			'groupfolder_id' => $id,
			'name' => "Espace0{$id}",
			'color_code' => '#46221f',
		];
	}

	private function groupfolder(int $id): array {
		return [
			'id' => $id,
			'mount_point' => "Espace0{$id}",
			'groups' => [
				"SPACE-GE-{$id}" => 31,
				"SPACE-U-{$id}" => 31,
			],
			'quota' => -3,
			'size' => 0,
			'acl' => true,
		];
	}

	/**
	 * Every workspace has its groupfolder, and the formatter returns
	 * the workspace name so the response content can be checked.
	 */
	private function mockExistingGroupfolders(): void {
		$folders = [];
		foreach ([1, 2, 3] as $id) {
			$folderDefinition = $this->createMock('OCA\GroupFolders\Folder\FolderWithMappingsAndCache');
			$folderDefinition
				->expects($this->any())
				->method('toArray')
				->willReturn($this->groupfolder($id))
			;
			$folders[$id] = $folderDefinition;
		}

		$this->folderHelper
			->expects($this->once())
			->method('getAllFoldersWithSize')
			->willReturn($folders)
		;
		$this->folderHelper
			->expects($this->never())
			->method('getFolder')
		;

		$this->workspaceFormatter
			->expects($this->any())
			->method('format')
			->willReturnCallback(fn (array $workspace, array $folderInfo) => [
				'name' => $workspace['name'],
				'groupfolderId' => $folderInfo['id'],
			])
		;
	}

	private function mockCurrentUser(string $uid, array $gids): void {
		$user = $this->createMock(IUser::class);
		$user
			->expects($this->any())
			->method('getUID')
			->willReturn($uid)
		;

		$this->userSession
			->expects($this->any())
			->method('getUser')
			->willReturn($user)
		;

		$this->groupManager
			->expects($this->once())
			->method('getUserGroupIds')
			->with($user)
			->willReturn($gids)
		;
	}

	public function testFindAllAsGeneralManagerReturnsAllWorkspaces(): void {
		$this->userService
			->expects($this->once())
			->method('isUserGeneralAdmin')
			->willReturn(true)
		;

		$this->groupManager
			->expects($this->never())
			->method('getUserGroupIds')
		;

		$this->workspaceService
			->expects($this->once())
			->method('getAll')
			->with(0, 25, 'Espace')
			->willReturn([
				$this->workspace(1),
				$this->workspace(2),
			])
		;

		$this->mockExistingGroupfolders();

		$actual = $this->controller->findAll('Espace', 0, 25);

		$this->assertInstanceOf(JSONResponse::class, $actual);
		$this->assertEquals(Http::STATUS_OK, $actual->getStatus());
		$this->assertEquals(
			[
				'Espace01' => [
					'name' => 'Espace01',
					'groupfolderId' => 1,
				],
				'Espace02' => [
					'name' => 'Espace02',
					'groupfolderId' => 2,
				],
			],
			$actual->getData()
		);
	}

	public function testFindAllAsUserReturnsOnlyWorkspacesOfItsUserGroups(): void {
		$this->userService
			->expects($this->once())
			->method('isUserGeneralAdmin')
			->willReturn(false)
		;

		$this->mockCurrentUser('user01', [
			'SPACE-U-1',
			'SPACE-GE-1',
			'SPACE-G-HR-1',
			'SPACE-U-3',
			'admin',
		]);

		$this->workspaceService
			->expects($this->once())
			->method('getAll')
			->with(
				null,
				null,
				null,
				'user01',
				$this->callback(fn (array $ids) => array_values($ids) === [1, 3])
			)
			->willReturn([
				$this->workspace(1),
				$this->workspace(3),
			])
		;

		$this->mockExistingGroupfolders();

		$actual = $this->controller->findAll();

		$this->assertEquals(
			[
				'Espace01' => [
					'name' => 'Espace01',
					'groupfolderId' => 1,
				],
				'Espace03' => [
					'name' => 'Espace03',
					'groupfolderId' => 3,
				],
			],
			$actual->getData()
		);
	}

	public function testFindAllAsUserWithoutUserGroupPassesNullSpaceIds(): void {
		$this->userService
			->expects($this->once())
			->method('isUserGeneralAdmin')
			->willReturn(false)
		;

		$this->mockCurrentUser('user01', ['admin']);

		$this->workspaceService
			->expects($this->once())
			->method('getAll')
			->with(null, null, null, 'user01', null)
			->willReturn([])
		;

		$this->folderHelper
			->expects($this->never())
			->method('getFolder')
		;

		$actual = $this->controller->findAll();

		$this->assertEquals(Http::STATUS_OK, $actual->getStatus());
		$this->assertEquals([], $actual->getData());
	}

	public function testFindAllSkipsWorkspaceWhoseGroupfolderDoesNotExist(): void {
		$this->userService
			->expects($this->once())
			->method('isUserGeneralAdmin')
			->willReturn(true)
		;

		$this->workspaceService
			->expects($this->once())
			->method('getAll')
			->willReturn([
				$this->workspace(1),
				$this->workspace(2),
			])
		;

		$folderDefinition = $this->createMock('OCA\GroupFolders\Folder\FolderWithMappingsAndCache');
		$folderDefinition
			->expects($this->once())
			->method('toArray')
			->willReturn($this->groupfolder(2))
		;

		$this->folderHelper
			->expects($this->once())
			->method('getAllFoldersWithSize')
			->willReturn([2 => $folderDefinition])
		;

		$this->logger
			->expects($this->once())
			->method('warning')
			->with('The groupfolder associated with Espace01 does not seem to exist.')
		;

		$this->workspaceFormatter
			->expects($this->once())
			->method('format')
			->with($this->workspace(2), $this->groupfolder(2))
			->willReturn(['name' => 'Espace02'])
		;

		$actual = $this->controller->findAll();

		$this->assertEquals(
			[
				'Espace02' => [
					'name' => 'Espace02',
				],
			],
			$actual->getData()
		);
	}

	public function testFindAllThrowsExceptionWhenGroupfolderFails(): void {
		$this->userService
			->expects($this->once())
			->method('isUserGeneralAdmin')
			->willReturn(true)
		;

		$this->workspaceService
			->expects($this->once())
			->method('getAll')
			->willReturn([
				$this->workspace(1),
			])
		;

		$this->folderHelper
			->expects($this->once())
			->method('getAllFoldersWithSize')
			->willThrowException(new GroupFolderFunctionException('Cannot use the getAllFoldersWithSize function from FolderManager.'))
		;

		$this->workspaceFormatter
			->expects($this->never())
			->method('format')
		;

		$this->expectException(GroupFolderFunctionException::class);
		$this->expectExceptionMessage('Cannot use the getAllFoldersWithSize function from FolderManager.');

		$this->controller->findAll();
	}

	public function testFindAllThrowsExceptionWhenGettingWorkspacesFails(): void {
		$this->userService
			->expects($this->once())
			->method('isUserGeneralAdmin')
			->willReturn(true)
		;

		$this->workspaceService
			->expects($this->once())
			->method('getAll')
			->willThrowException(new \Exception('Database error'))
		;

		$this->folderHelper
			->expects($this->never())
			->method('getFolder')
		;

		$this->expectException(\Exception::class);
		$this->expectExceptionMessage('Database error');

		$this->controller->findAll();
	}

	/**
	 * Whether the connected user is a General Manager, and a member of the workspace.
	 */
	private function mockAccess(bool $isGeneralManager, bool $isMember): void {
		$this->userService
			->expects($this->any())
			->method('isUserGeneralAdmin')
			->willReturn($isGeneralManager)
		;

		$this->userService
			->expects($this->any())
			->method('isMemberOfSpace')
			->with(3)
			->willReturn($isMember)
		;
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
			->method('isInSpaceGroups')
			->with($this->isInstanceOf(IUser::class), $this->callback(fn (array $space) => $space['id'] === 2))
			->willReturn($isMember)
		;
	}

	public function testFindAsGeneralManagerReturnsTheWorkspaceKeyedByName(): void {
		$this->mockAccess(true, false);

		$this->spaceManager
			->expects($this->once())
			->method('get')
			->with(3)
			->willReturn(['id' => 3, 'name' => 'Espace03'])
		;

		$actual = $this->controller->find(3);

		$this->assertEquals(Http::STATUS_OK, $actual->getStatus());
		$this->assertEquals(['Espace03' => ['id' => 3, 'name' => 'Espace03']], $actual->getData());
	}

	public function testFindAsMemberReturnsTheWorkspace(): void {
		$this->mockAccess(false, true);

		$this->spaceManager
			->expects($this->once())
			->method('get')
			->with(3)
			->willReturn(['id' => 3, 'name' => 'Espace03'])
		;

		$actual = $this->controller->find(3);

		$this->assertEquals(Http::STATUS_OK, $actual->getStatus());
		$this->assertEquals(['Espace03'], array_keys($actual->getData()));
	}

	public function testFindAsNonMemberReturnsNotFound(): void {
		$this->mockAccess(false, false);

		$this->spaceManager
			->expects($this->never())
			->method('get')
		;

		$actual = $this->controller->find(3);

		$this->assertEquals(Http::STATUS_NOT_FOUND, $actual->getStatus());
		$this->assertEquals([], $actual->getData());
	}

	public function testFindReturnsNotFoundForAMissingWorkspace(): void {
		$this->mockAccess(true, false);

		$this->spaceManager
			->expects($this->once())
			->method('get')
			->with(3)
			->willReturn(null)
		;

		$actual = $this->controller->find(3);

		$this->assertEquals(Http::STATUS_NOT_FOUND, $actual->getStatus());
	}

	public function testFindReturnsNotFoundForAWorkspaceWithoutGroupfolder(): void {
		$this->mockAccess(true, false);

		$this->spaceManager
			->expects($this->once())
			->method('get')
			->with(3)
			->willThrowException(new NotFoundException('Failed loading groupfolder with the folderId 3'))
		;

		$actual = $this->controller->find(3);

		$this->assertEquals(Http::STATUS_NOT_FOUND, $actual->getStatus());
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
