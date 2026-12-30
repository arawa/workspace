<?php

declare(strict_types=1);

/**
 * @copyright Copyright (c) 2024 Arawa
 *
 * @author 2024 Baptiste Fotia <baptiste.fotia@arawa.fr>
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

namespace OCA\Workspace\Tests\Unit\Service\Workspace;

use Mockery;
use OCA\Workspace\Db\Space;
use OCA\Workspace\Db\SpaceMapper;
use OCA\Workspace\Exception\GroupFolderFunctionException;
use OCA\Workspace\Exception\InvalidParamException;
use OCA\Workspace\Exception\NotFoundException;
use OCA\Workspace\Exception\Notification\BadRequestException;
use OCA\Workspace\Exception\SpacenameExistException;
use OCA\Workspace\Exception\WorkspaceNameSpecialCharException;
use OCA\Workspace\Formatter\Group\GroupFormatter;
use OCA\Workspace\Formatter\User\UserFormatter;
use OCA\Workspace\Formatter\Workspace\Ocs\WorkspaceOcsFormatter;
use OCA\Workspace\Formatter\Workspace\WorkspaceFormatter;
use OCA\Workspace\Helper\FolderStorageManagerHelper;
use OCA\Workspace\Helper\GroupfolderHelper;
use OCA\Workspace\Service\Group\AddedGroups;
use OCA\Workspace\Service\Group\AdminUserGroup;
use OCA\Workspace\Service\Group\ConnectedGroupsService;
use OCA\Workspace\Service\Group\SubGroup;
use OCA\Workspace\Service\Group\UserGroup;
use OCA\Workspace\Service\Group\WorkspaceGroupsResolver;
use OCA\Workspace\Service\Group\WorkspaceManagerGroup;
use OCA\Workspace\Service\User\UserService;
use OCA\Workspace\Service\Workspace\ColorCode;
use OCA\Workspace\Service\Workspace\RootFolder;
use OCA\Workspace\Service\Workspace\SpaceManager;
use OCA\Workspace\Service\Workspace\WorkspaceCheckService;
use OCA\Workspace\Service\Workspace\WorkspaceService;
use OCA\Workspace\Validator\Workspace\ColorValidator;
use OCP\AppFramework\Http;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\AppFramework\Services\IAppConfig;
use OCP\Files\Cache\ICacheEntry;
use OCP\IGroup;
use OCP\IGroupManager;
use OCP\IUser;
use OCP\IUserManager;
use OCP\IUserSession;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class SpaceManagerTest extends TestCase {

	private MockObject&AddedGroups $addedGroups;
	private MockObject&AdminUserGroup $adminUserGroup;
	private MockObject&ColorCode $colorCode;
	private MockObject&ConnectedGroupsService $conntectedGroupService;
	private MockObject&GroupfolderHelper $folderHelper;
	private MockObject&IGroupManager $groupManager;
	private MockObject&IUserManager $userManager;
	private MockObject&LoggerInterface $logger;
	private MockObject&FolderStorageManagerHelper $folderStorageManagerHelper;
	private MockObject&RootFolder $rootFolder;
	private MockObject&SpaceMapper $spaceMapper;
	private MockObject&SubGroup $subGroup;
	private MockObject&UserFormatter $userFormatter;
	private MockObject&UserGroup $userGroup;
	private MockObject&UserService $userService;
	private MockObject&WorkspaceCheckService $workspaceCheck;
	private MockObject&WorkspaceManagerGroup $workspaceManagerGroup;
	private MockObject&WorkspaceService $workspaceService;
	private MockObject&IUserSession $userSession;
	private MockObject&WorkspaceFormatter $workspaceFormatter;
	private WorkspaceOcsFormatter $workspaceOcsFormatter;

	private SpaceManager $spaceManager;

	private const CURRENT_USER_IS_GENERAL_MANAGER = true;

	public function setUp(): void {
		parent::setUp();

		$this->addedGroups = $this->createMock(AddedGroups::class);
		$this->adminUserGroup = $this->createMock(AdminUserGroup::class);
		$this->colorCode = $this->createMock(ColorCode::class);
		$this->conntectedGroupService = $this->createMock(ConnectedGroupsService::class);
		$this->folderHelper = $this->createMock(GroupfolderHelper::class);
		$this->groupManager = $this->createMock(IGroupManager::class);
		$this->folderStorageManagerHelper = $this->createMock(FolderStorageManagerHelper::class);
		$this->logger = $this->createMock(LoggerInterface::class);
		$this->rootFolder = $this->createMock(RootFolder::class);
		$this->spaceMapper = $this->createMock(SpaceMapper::class);
		$this->subGroup = $this->createMock(SubGroup::class);
		$this->userFormatter = $this->createMock(UserFormatter::class);
		$this->userGroup = $this->createMock(UserGroup::class);
		$this->userManager = $this->createMock(IUserManager::class);
		$this->userService = $this->createMock(UserService::class);
		$this->workspaceCheck = $this->createMock(WorkspaceCheckService::class);
		$this->workspaceManagerGroup = $this->createMock(WorkspaceManagerGroup::class);
		$this->workspaceService = $this->createMock(WorkspaceService::class);
		$this->userManager = $this->createMock(IUserManager::class);
		$this->userSession = $this->createMock(IUserSession::class);
		$this->workspaceFormatter = $this->createMock(WorkspaceFormatter::class);
		$this->workspaceOcsFormatter = new WorkspaceOcsFormatter(
			new WorkspaceGroupsResolver($this->groupManager, $this->logger)
		);

		$this->spaceManager = new SpaceManager(
			$this->folderHelper,
			$this->rootFolder,
			$this->workspaceCheck,
			$this->userGroup,
			$this->adminUserGroup,
			$this->addedGroups,
			$this->folderStorageManagerHelper,
			$this->subGroup,
			$this->userManager,
			$this->spaceMapper,
			$this->conntectedGroupService,
			$this->logger,
			$this->userFormatter,
			$this->userService,
			$this->groupManager,
			$this->workspaceManagerGroup,
			$this->workspaceService,
			$this->colorCode,
			$this->userSession,
			$this->workspaceFormatter,
			$this->workspaceOcsFormatter,
			new ColorValidator(),
		);
	}

	public function tearDown(): void {
		Mockery::close();
	}

	public function testFindAWorkspaceForOcsController(): void {
		$spaceId = 4;
		$folderId = 4;

		/** @var Space&MockObject */
		$space = $this->createMock(Space::class);

		$groupfolder = [
			'id' => 4,
			'mount_point' => 'Espace04',
			'groups' => [
				'SPACE-GE-4' => [
					'displayName' => 'WM-Espace04',
					'permissions' => 31,
					'type' => 'group',
				],
				'SPACE-U-4' => [
					'displayName' => 'U-Espace04',
					'permissions' => 31,
					'type' => 'group',
				],
			],
			'quota' => -3,
			'size' => 0,
			'acl' => true,
			'manage' => [
				[
					'type' => 'group',
					'id' => 'SPACE-GE-4',
					'displayname' => 'WM-Espace04',
				],
			],
			'root_cache_entry' => null,
		];

		$this->spaceMapper
			->expects($this->once())
			->method('find')
			->with($spaceId)
			->willReturn($space)
		;

		$space
			->expects($this->any())
			->method('getGroupfolderId')
			->willReturn($folderId)
		;

		$folderDefinition = $this->createMock('OCA\GroupFolders\Folder\FolderWithMappingsAndCache');

		$this->folderHelper
			->expects($this->any())
			->method('getFolder')
			->willReturn($folderDefinition)
		;

		$timestamp = (new \DateTimeImmutable('now'))->getTimestamp();

		$folderDefinition
			->expects($this->any())
			->method('toArray')
			->willReturn($groupfolder)
		;

		$space
			->expects($this->any())
			->method('jsonSerialize')
			->willReturn([
				'id' => 4,
				'groupfolder_id' => 4,
				'name' => 'Espace04',
				'color_code' => '#93b250'
			])
		;

		$this->rootFolder
			->expects($this->any())
			->method('getRootFolderStorageId')
			->willReturn(2)
		;

		$workspaceFormatter = new WorkspaceFormatter(
			new WorkspaceGroupsResolver($this->groupManager, $this->logger),
			$this->userService,
		);

		$expected = $workspaceFormatter->format($space->jsonSerialize(), $groupfolder);

		$spaceManager = new SpaceManager(
			$this->folderHelper,
			$this->rootFolder,
			$this->workspaceCheck,
			$this->userGroup,
			$this->adminUserGroup,
			$this->addedGroups,
			$this->folderStorageManagerHelper,
			$this->subGroup,
			$this->userManager,
			$this->spaceMapper,
			$this->conntectedGroupService,
			$this->logger,
			$this->userFormatter,
			$this->userService,
			$this->groupManager,
			$this->workspaceManagerGroup,
			$this->workspaceService,
			$this->colorCode,
			$this->userSession,
			$workspaceFormatter,
			$this->workspaceOcsFormatter,
			new ColorValidator(),
		);

		$actual = $spaceManager->get($spaceId);

		$this->assertEquals($expected, $actual);
		$this->assertIsArray($actual);
	}

	public function testFindAWorkspaceAndReturnNull(): void {
		$spaceId = 4;

		$this->spaceMapper
			->expects($this->once())
			->method('find')
			->with($spaceId)
			->willReturn(null)
		;

		$actual = $this->spaceManager->get($spaceId);

		$this->assertNull($actual);
	}

	public function testThrowsNotFoundExceptionWhenGettingWorkspaceWithGroupfolderReturningFalse(): void {
		$spaceId = 4;
		$folderId = 4;

		/** @var Space&MockObject */
		$space = $this->createMock(Space::class);

		$this->spaceMapper
			->expects($this->once())
			->method('find')
			->with($spaceId)
			->willReturn($space)
		;

		$space
			->expects($this->any())
			->method('getGroupfolderId')
			->willReturn($folderId)
		;

		$this->rootFolder
			->expects($this->any())
			->method('getRootFolderStorageId')
			->willReturn(2)
		;

		$this->folderHelper
			->expects($this->once())
			->method('getFolder')
			->willReturn(null)
		;

		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage("Failed loading groupfolder with the folderId {$folderId}");

		$this->spaceManager->get($spaceId);
	}

	public function testThrowsNotFoundExceptionWhenGettingWorkspaceWithGroupfolderReturningNull(): void {
		$spaceId = 4;
		$folderId = 4;

		/** @var Space&MockObject */
		$space = $this->createMock(Space::class);

		$this->spaceMapper
			->expects($this->once())
			->method('find')
			->with($spaceId)
			->willReturn($space)
		;

		$space
			->expects($this->any())
			->method('getGroupfolderId')
			->willReturn($folderId)
		;

		$this->rootFolder
			->expects($this->any())
			->method('getRootFolderStorageId')
			->willReturn(2)
		;

		$this->folderHelper
			->expects($this->once())
			->method('getFolder')
			->willReturn(null)
		;

		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage("Failed loading groupfolder with the folderId {$folderId}");

		$this->spaceManager->get($spaceId);

	}

	public function testArrayAfterCreatedTheEspace01Workspace(): void {
		$rootCacheEntry = $this->createMock(ICacheEntry::class);
		$rootCacheEntry->method('getSize')->willReturn(2048);

		$groupfolder = [
			'id' => 1,
			'mount_point' => 'Espace01',
			'groups' => [
				'SPACE-GE-1' => 31,
				'SPACE-U-1' => 31,
			],
			'quota' => -3,
			'root_cache_entry' => $rootCacheEntry,
			'acl' => true,
			'manage' => [
				0 => [
					'type' => 'group',
					'id' => 'SPACE-GE-1',
					'displayname' => 'WM-Espace01',
				],
			],
			'group_details' => [
				'SPACE-GE-1' => [
					'displayName' => 'SPACE-GE-1',
					'permissions' => 31,
					'type' => 'group',
				],
				'SPACE-U-1' => [
					'displayName' => 'SPACE-U-1',
					'permissions' => 31,
					'type' => 'group',
				],
			],
		];

		$this->folderHelper
			->expects($this->once())
			->method('createFolder')
			->with('Espace01')
			->willReturn(1)
		;

		$this->rootFolder
			->expects($this->once())
			->method('getRootFolderStorageId')
			->willReturn(1)
		;

		$folderDefinition = $this->createMock('OCA\GroupFolders\Folder\FolderWithMappingsAndCache');

		$this->folderHelper
			->expects($this->once())
			->method('getFolder')
			->with(1, 1)
			->willReturn($folderDefinition)
		;

		$folderDefinition
			->expects($this->once())
			->method('toArray')
			->willReturn($groupfolder)
		;

		$workspaceManagerGroupMock = $this->createMock(IGroup::class);
		$workspaceManagerGroupMock
			->expects($this->any())
			->method('getGID')
			->willReturn('SPACE-GE-1')
		;
		$workspaceManagerGroupMock
			->expects($this->once())
			->method('getDisplayName')
			->willReturn('WM-Espace01')
		;

		$userGroupMock = $this->createMock(IGroup::class);
		$userGroupMock
			->expects($this->any())
			->method('getGID')
			->willReturn('SPACE-U-1')
		;

		$userGroupMock
			->expects($this->any())
			->method('getDisplayName')
			->willReturn('U-Espace01')
		;

		$this->workspaceManagerGroup
			->expects($this->any())
			->method('create')
			->willReturn($workspaceManagerGroupMock)
		;

		$this->userGroup
			->expects($this->once())
			->method('create')
			->willReturn($userGroupMock)
		;

		$this->colorCode
			->expects($this->once())
			->method('generate')
			->willReturn('#a50b1c')
		;

		$userMock = $this->createMock(IUser::class);
		$this->userSession
			->expects($this->once())
			->method('getUser')
			->willReturn($userMock)
		;

		$space = $this->spaceManager->create('Espace01');

		$this->assertEquals(
			$space,
			[
				'name' => 'Espace01',
				'id' => null,
				'id_space' => null,
				'folder_id' => 1,
				'color' => '#a50b1c',
				'groups' => [
					'SPACE-GE-1' => [
						'gid' => 'SPACE-GE-1',
						'displayName' => 'WM-Espace01',
						'types' => [],
						'usersCount' => 0,
						'slug' => 'SPACE-GE-1'
					],
					'SPACE-U-1' => [
						'gid' => 'SPACE-U-1',
						'displayName' => 'U-Espace01',
						'types' => [],
						'usersCount' => 0,
						'slug' => 'SPACE-U-1'
					],
				],
				'added_groups' => (object)[],
				'quota' => -3,
				'size' => 2048,
				'acl' => true,
				'manage' => [
					0 => [
						'type' => 'group',
						'id' => 'SPACE-GE-1',
						'displayname' => 'WM-Espace01',
					],
				],
				'usersCount' => 0,
			]
		);
	}

	public function testCreateWorkspaceWithoutUserSession(): void {
		$this->folderHelper
			->method('createFolder')
			->willReturn(1)
		;

		$folderDefinition = $this->createMock('OCA\GroupFolders\Folder\FolderWithMappingsAndCache');
		$folderDefinition
			->method('toArray')
			->willReturn([
				'id' => 1,
				'mount_point' => 'Espace01',
				'groups' => [],
				'quota' => -3,
				'size' => 0,
				'acl' => true,
				'manage' => [],
				'group_details' => [],
			])
		;

		$this->rootFolder
			->method('getRootFolderStorageId')
			->willReturn(1)
		;

		$this->folderHelper
			->method('getFolder')
			->willReturn($folderDefinition)
		;

		$workspaceManagerGroupMock = $this->createMock(IGroup::class);
		$workspaceManagerGroupMock->method('getGID')->willReturn('SPACE-GE-1');
		$userGroupMock = $this->createMock(IGroup::class);
		$userGroupMock->method('getGID')->willReturn('SPACE-U-1');

		$this->workspaceManagerGroup->method('create')->willReturn($workspaceManagerGroupMock);
		$this->userGroup->method('create')->willReturn($userGroupMock);

		// occ runs without a logged-in user
		$this->userSession
			->expects($this->once())
			->method('getUser')
			->willReturn(null)
		;

		$this->logger
			->expects($this->once())
			->method('info')
			->with('Workspace Espace01 created by an admin user from the command line')
		;

		$space = $this->spaceManager->create('Espace01');

		$this->assertSame('Espace01', $space['name']);
	}

	public function testBlankException(): void {
		$this->expectException(BadRequestException::class);
		$this->expectExceptionMessage('spaceName must be provided');

		$this->spaceManager->create('');
	}

	public function testContainSpecialCharInTheWorkspaceName(): void {
		$this->expectException(WorkspaceNameSpecialCharException::class);

		$this->workspaceCheck
			->expects($this->once())
			->method('containSpecialChar')
			->willReturn(true)
		;

		$this->spaceManager->create('Esp@ce01');
	}

	public function testWorkspaceAlreadyExist(): void {
		$this->expectException(SpacenameExistException::class);
		$this->expectExceptionCode(Http::STATUS_CONFLICT);

		$this->workspaceCheck
			->expects($this->once())
			->method('isExist')
			->willReturn(true)
		;

		$this->spaceManager->create('Espace01');
	}

	/**
	 * The name is trimmed before the checks: "Espace01 " used to pass the
	 * duplicate check, then was stored as "Espace01", a second one.
	 */
	public function testChecksTheTrimmedNameForDuplicates(): void {
		$this->expectException(SpacenameExistException::class);

		$this->workspaceCheck
			->expects($this->once())
			->method('isExist')
			->with('Espace01')
			->willReturn(true)
		;

		$this->spaceManager->create(" Espace01 \n");
	}

	public function testRefusesANameMadeOfBlanks(): void {
		$this->expectException(BadRequestException::class);

		$this->spaceManager->create('   ');
	}

	public function testRefusesToRemoveUsersWhenTheManagerGroupIsMissing(): void {
		$this->groupManager->method('get')->with('SPACE-GE-1')->willReturn(null);
		$group = $this->createMock(IGroup::class);
		$group->expects($this->never())->method('removeUser');

		$this->expectException(\OCP\AppFramework\OCS\OCSNotFoundException::class);

		$this->spaceManager->removeUsersFromUserGroup(['id' => 1, 'groups' => ['SPACE-U-1' => []]], $group, []);
	}

	public function testRefusesToRenameToANameMadeOfBlanks(): void {
		$space = new Space();
		$space->setSpaceId(1);
		$space->setGroupfolderId(1);
		$space->setSpaceName('Espace01');
		$this->spaceMapper->method('find')->willReturn($space);
		$this->folderHelper->expects($this->never())->method('renameFolder');

		$this->expectException(BadRequestException::class);

		$this->spaceManager->rename(1, " \t ");
	}

	private function createSubGroup(
		int $id,
		int $groupfolderId,
		string $spacename,
		string $gid,
		string $groupname): IGroup {

		$space = $this->createMock(Space::class);
		$group = $this->createMock(IGroup::class);

		$this->spaceMapper
			->expects($this->once())
			->method('find')
			->with($id)
			->willReturn($space)
		;

		$space
			->expects($this->once())
			->method('getSpaceName')
			->willReturn($spacename)
		;

		$space
			->expects($this->once())
			->method('getGroupfolderId')
			->willReturn($groupfolderId)
		;

		$this->subGroup
			->expects($this->once())
			->method('create')
			->with($groupname, $id, $spacename)
			->willReturn($group)
		;

		$group
			->expects($this->exactly(2))
			->method('getGID')
			->willReturn($gid)
		;

		$this->folderHelper
			->expects($this->once())
			->method('addApplicableGroup')
			->with($groupfolderId, $gid)
		;

		$this->logger
			->expects($this->once())
			->method('info')
			->with("The subgroup {$gid} has been created within the workspace {$spacename} ({$id})")
		;

		return $this->spaceManager->createSubgroup($id, $groupname);
	}

	public function testCreateSubgroup(): void {
		$id = 1;
		$spacename = 'Espace01';
		$groupname = 'HR';

		$gid = 'SPACE-G-HR-1';
		$groupfolderId = 42;

		$actual = $this->createSubgroup($id, $groupfolderId, $spacename, $gid, $groupname);

		$this->assertInstanceOf(IGroup::class, $actual, "The createSubGroup function doesn't return a IGroup instance.");
	}

	public function testCreateSubgroupDeletesTheGroupItCannotAttach(): void {
		$space = $this->createMock(Space::class);
		$space->method('getSpaceName')->willReturn('Espace01');
		$space->method('getGroupfolderId')->willReturn(42);
		$this->spaceMapper->method('find')->with(1)->willReturn($space);

		$group = $this->createMock(IGroup::class);
		$group->method('getGID')->willReturn('SPACE-G-HR-1');
		$this->subGroup->method('create')->willReturn($group);

		$this->folderHelper
			->method('addApplicableGroup')
			->willThrowException(new \RuntimeException('groupfolders failed'))
		;

		$group->expects($this->once())->method('delete');

		$this->expectException(\RuntimeException::class);
		$this->spaceManager->createSubgroup(1, 'HR');
	}

	public function testPreventDuplicateCreateSubgroup(): void {
		$id = 1;
		$spacename = 'Espace01';
		$groupname = 'HR';

		$space = $this->createMock(Space::class);

		$this->spaceMapper
			->expects($this->once())
			->method('find')
			->with($id)
			->willReturn($space)
		;

		$space
			->expects($this->once())
			->method('getSpaceName')
			->willReturn($spacename)
		;

		$this->subGroup
			->expects($this->once())
			->method('create')
			->with($groupname, $id, $spacename)
			->willThrowException(new OCSBadRequestException("The group {$groupname} already exists for this workspace."))
		;

		$this->expectException(OCSBadRequestException::class);
		$this->expectExceptionMessage("The group {$groupname} already exists for this workspace.");

		$this->spaceManager->createSubgroup($id, $groupname);
	}

	public function testCreateSubgroupWithASlash(): void {
		$id = 1;
		$spacename = 'Espace01';
		$groupname = 'HR';

		$gid = 'SPACE-G-/-1';
		$groupfolderId = 42;

		$actual = $this->createSubgroup($id, $groupfolderId, $spacename, $gid, $groupname);

		$this->assertInstanceOf(IGroup::class, $actual, "The createSubGroup function doesn't return a IGroup instance.");
	}

	public function testCreateSubgroupWithHooks(): void {
		$id = 1;
		$spacename = 'Espace01';
		$groupname = 'HR';

		$gid = 'SPACE-G-Place {42}-1';
		$groupfolderId = 42;

		$actual = $this->createSubgroup($id, $groupfolderId, $spacename, $gid, $groupname);

		$this->assertInstanceOf(IGroup::class, $actual, "The createSubGroup function doesn't return a IGroup instance.");
	}

	public function testCreateSubgroupWithBackslashes(): void {
		$id = 1;
		$spacename = 'Espace01';
		$groupname = 'HR';

		$gid = 'SPACE-G-Place \42\-1';
		$groupfolderId = 42;

		$actual = $this->createSubgroup($id, $groupfolderId, $spacename, $gid, $groupname);

		$this->assertInstanceOf(IGroup::class, $actual, "The createSubGroup function doesn't return a IGroup instance.");
	}

	public function testCreateSubgroupWithBrackets(): void {
		$id = 1;
		$spacename = 'Espace01';
		$groupname = 'HR';

		$gid = 'SPACE-G-Place (42)-1';
		$groupfolderId = 42;

		$actual = $this->createSubgroup($id, $groupfolderId, $spacename, $gid, $groupname);

		$this->assertInstanceOf(IGroup::class, $actual, "The createSubGroup function doesn't return a IGroup instance.");
	}

	public function testThrowsNotFoundExceptionWhenFindingGroupsWithGroupfolderReturningNull(): void {
		$spaceId = 4;
		$folderId = 4;

		/** @var Space&MockObject */
		$space = $this->createMock(Space::class);

		$this->spaceMapper
			->expects($this->once())
			->method('find')
			->with($spaceId)
			->willReturn($space)
		;

		$space
			->expects($this->any())
			->method('getGroupfolderId')
			->willReturn($folderId)
		;

		$this->rootFolder
			->expects($this->any())
			->method('getRootFolderStorageId')
			->willReturn(2)
		;

		$this->folderHelper
			->expects($this->once())
			->method('getFolder')
			->willReturn(null)
		;

		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage("Failed loading groupfolder with the folderId {$folderId}");

		$this->spaceManager->findGroupsBySpaceId($spaceId);
	}

	public function testFindGroupsBySpaceId(): void {
		$spaceId = 1;
		$groupfolder
			= [
				'id' => 1,
				'mount_point' => 'Espace01',
				'groups' => [
					'SPACE-GE-1' => [
						'displayName' => 'WM-Espace01',
						'permissions' => 31,
						'type' => 'group',
					],
					'SPACE-U-1' => [
						'displayName' => 'U-Espace01',
						'permissions' => 31,
						'type' => 'group',
					],
				],
				'quota' => -3,
				'size' => 0,
				'acl' => true,
				'manage' => [
					[
						'type' => 'group',
						'id' => 'SPACE-GE-1',
						'displayname' => 'WM-Espace01',
					],
				]
			]
		;

		/** @var Space&MockObject */
		$space = $this->createMock(Space::class);

		$this->spaceMapper
			->expects($this->once())
			->method('find')
			->with($spaceId)
			->willReturn($space)
		;

		$space
			->expects($this->once())
			->method('getGroupfolderId')
			->willReturn(1)
		;

		$this->rootFolder
			->expects($this->any())
			->method('getRootFolderStorageId')
			->willReturn(2)
		;

		$folderDefinition = $this->createMock('OCA\GroupFolders\Folder\FolderWithMappingsAndCache');

		$this->folderHelper
			->expects($this->once())
			->method('getFolder')
			->willReturn($folderDefinition)
		;

		$folderDefinition
			->expects($this->once())
			->method('toArray')
			->willReturn($groupfolder)
		;

		$groupUser = $this->createMock(IGroup::class);
		$groupWorkspaceManagerUser = $this->createMock(IGroup::class);

		$this->groupManager
			->expects($this->any())
			->method('get')
			->willReturn($groupUser, $groupWorkspaceManagerUser)
		;

		$groupUser
			->expects($this->any())
			->method('getGID')
			->willReturn('SPACE-U-1')
		;
		$groupUser
			->expects($this->any())
			->method('getDisplayName')
			->willReturn('U-Espace01')
		;
		$groupUser
			->expects($this->any())
			->method('count')
			->willReturn(0)
		;
		$groupUser
			->expects($this->any())
			->method('getBackendNames')
			->willReturn(['Database'])
		;

		$groupWorkspaceManagerUser
			->expects($this->any())
			->method('count')
			->willReturn(0)
		;
		$groupWorkspaceManagerUser
			->expects($this->any())
			->method('getGID')
			->willReturn('SPACE-GE-1')
		;
		$groupWorkspaceManagerUser
			->expects($this->any())
			->method('getDisplayName')
			->willReturn('WM-Espace01')
		;
		$groupWorkspaceManagerUser
			->expects($this->any())
			->method('getBackendNames')
			->willReturn(['Database'])
		;

		$groupFormatter = Mockery::mock(GroupFormatter::class);
		$groupFormatter
			->shouldReceive('formatGroups')
			->with([$groupUser, $groupWorkspaceManagerUser])
			->andReturn([
				'SPACE-GE-1' => [
					'gid' => 'SPACE-GE-1',
					'displayName' => 'WM-Espace01',
					'types' => [
						'Database'
					],
					'usersCount' => 0,
					'slug' => 'SPACE-GE-1'
				],
				'SPACE-U-1' => [
					'gid' => 'SPACE-U-1',
					'displayName' => 'U-Espace01',
					'types' => [
						'Database'
					],
					'usersCount' => 0,
					'slug' => 'SPACE-U-1'
				]
			])
		;

		$actual = $this->spaceManager->findGroupsBySpaceId($spaceId);

		$expected = [
			'SPACE-GE-1' => [
				'gid' => 'SPACE-GE-1',
				'displayName' => 'WM-Espace01',
				'types' => [
					'Database'
				],
				'usersCount' => 0,
				'slug' => 'SPACE-GE-1'
			],
			'SPACE-U-1' => [
				'gid' => 'SPACE-U-1',
				'displayName' => 'U-Espace01',
				'types' => [
					'Database'
				],
				'usersCount' => 0,
				'slug' => 'SPACE-U-1'
			]
		];

		$this->assertEquals($expected, $actual);
	}

	public function testFindAll(): void {
		$rootCacheEntry = $this->createMock(ICacheEntry::class);
		$rootCacheEntry->method('getSize')->willReturn(0);

		$groupfolder
			= [
				'id' => 1,
				'mount_point' => 'Espace01',
				'groups' => [
					'SPACE-GE-1' => 31,
					'SPACE-U-1' => 31
				],
				'quota' => -3,
				'root_cache_entry' => $rootCacheEntry,
				'acl' => true,
				'manage' => [
					[
						'type' => 'group',
						'id' => 'SPACE-GE-1',
						'displayname' => 'WM-Espace01'
					]
				]
			]
		;

		$this->workspaceService
			->expects($this->once())
			->method('getAll')
			->willReturn([
				[
					'id' => 1,
					'groupfolder_id' => 1,
					'name' => 'Espace01',
					'color_code' => '#46221f'
				]
			])
		;

		$this->rootFolder
			->expects($this->any())
			->method('getRootFolderStorageId')
			->willReturn(2)
		;

		$folderDefinition = $this->createMock('OCA\GroupFolders\Folder\FolderWithMappingsAndCache');

		$this->folderHelper
			->expects($this->once())
			->method('getAllFoldersWithSize')
			->willReturn([1 => $folderDefinition])
		;

		$folderDefinition
			->expects($this->once())
			->method('toArray')
			->willReturn($groupfolder)
		;

		$groupUser = $this->createMock(IGroup::class);
		$groupUser
			->expects($this->any())
			->method('getGID')
			->willReturn('SPACE-U-1')
		;
		$groupUser
			->expects($this->any())
			->method('getDisplayName')
			->willReturn('U-Espace01')
		;
		$groupUser
			->expects($this->any())
			->method('getBackendNames')
			->willReturn(['Database'])
		;

		$groupUser
			->expects($this->any())
			->method('count')
			->willReturn(0)
		;

		$groupWorkspaceManager = $this->createMock(IGroup::class);
		$groupWorkspaceManager
			->expects($this->any())
			->method('getGID')
			->willReturn('SPACE-GE-1')
		;
		$groupWorkspaceManager
			->expects($this->any())
			->method('getDisplayName')
			->willReturn('WM-Espace01')
		;
		$groupWorkspaceManager
			->expects($this->any())
			->method('getBackendNames')
			->willReturn(['Database'])
		;

		$groupWorkspaceManager
			->expects($this->any())
			->method('count')
			->willReturn(0)
		;

		$this->groupManager
			->expects($this->any())
			->method('get')
			->willReturn($groupUser, $groupWorkspaceManager)
		;

		$this->userService
			->expects($this->any())
			->method('isUserGeneralAdmin')
			->willReturn(self::CURRENT_USER_IS_GENERAL_MANAGER)
		;

		$groupFormatter = Mockery::mock(GroupFormatter::class);
		$groupFormatter
			->shouldReceive('formatGroups')
			->with([$groupUser, $groupWorkspaceManager])
			->andReturn([
				'SPACE-GE-1' => [
					'gid' => 'SPACE-GE-1',
					'displayName' => 'WM-Espace01',
					'types' => [
						'Database'
					],
					'usersCount' => 0,
					'slug' => 'SPACE-GE-1'
				],
				'SPACE-U-1' => [
					'gid' => 'SPACE-U-1',
					'displayName' => 'U-Espace01',
					'types' => [
						'Database'
					],
					'usersCount' => 0,
					'slug' => 'SPACE-U-1'
				]
			])
		;

		$actual = $this->spaceManager->findAll();

		$expected
			= [
				[
					'id' => 1,
					'mount_point' => 'Espace01',
					'groups' => (object)[
						'SPACE-GE-1' => [
							'gid' => 'SPACE-GE-1',
							'displayName' => 'WM-Espace01',
							'types' => [
								'Database'
							],
							'usersCount' => 0,
							'slug' => 'SPACE-GE-1'
						],
						'SPACE-U-1' => [
							'gid' => 'SPACE-U-1',
							'displayName' => 'U-Espace01',
							'types' => [
								'Database'
							],
							'usersCount' => 0,
							'slug' => 'SPACE-U-1'
						]
					],
					'quota' => -3,
					'size' => 0,
					'acl' => true,
					'manage' => [
						[
							'type' => 'group',
							'id' => 'SPACE-GE-1',
							'displayname' => 'WM-Espace01'
						]
					],
					'groupfolder_id' => 1,
					'name' => 'Espace01',
					'color_code' => '#46221f',
					'usersCount' => 0,
					'added_groups' => (object)[]
				]
			]
		;

		$this->assertEquals($expected, $actual);
	}

	public function testFindAllSkipsWorkspaceWithoutGroupfolder(): void {
		$workspace = [
			'id' => 1,
			'groupfolder_id' => 1,
			'name' => 'Espace01',
			'color_code' => '#46221f',
		];

		$this->workspaceService->method('getAll')->willReturn([$workspace]);
		$this->folderHelper->method('getAllFoldersWithSize')->willReturn([]);

		$this->logger
			->expects($this->once())
			->method('warning')
			->with($this->stringContains('Espace01'))
		;

		$this->assertSame([], $this->spaceManager->findAll());
	}

	public function testFindAllFetchesTheGroupfoldersInOneCall(): void {
		$this->workspaceService->method('getAll')->willReturn([
			['id' => 1, 'groupfolder_id' => 1, 'name' => 'Espace01', 'color_code' => '#46221f'],
			['id' => 2, 'groupfolder_id' => 2, 'name' => 'Espace02', 'color_code' => '#46221f'],
		]);

		$this->folderHelper
			->expects($this->once())
			->method('getAllFoldersWithSize')
			->willReturn([])
		;
		$this->folderHelper->expects($this->never())->method('getFolder');

		$this->spaceManager->findAll();
	}

	public function testFindAllLetTheGroupfolderFailureThrough(): void {
		$this->workspaceService->method('getAll')->willReturn([
			['id' => 1, 'groupfolder_id' => 1, 'name' => 'Espace01', 'color_code' => '#46221f'],
		]);
		$this->folderHelper
			->method('getAllFoldersWithSize')
			->willThrowException(new GroupFolderFunctionException('boom'))
		;

		$this->expectException(GroupFolderFunctionException::class);

		$this->spaceManager->findAll();
	}

	public function testFindAddedGroupIdsKeepsOnlyTheAttachedNextcloudGroups(): void {
		$space = new Space();
		$space->setSpaceId(1);
		$space->setGroupfolderId(10);

		$this->spaceMapper->method('find')->with(1)->willReturn($space);
		$this->rootFolder->method('getRootFolderStorageId')->willReturn(2);

		$folder = $this->createMock('OCA\GroupFolders\Folder\FolderWithMappingsAndCache');
		$folder
			->method('toArray')
			->willReturn([
				'groups' => [
					'SPACE-GE-1' => 31,
					'SPACE-U-1' => 31,
					'Marketing' => 31,
					'Compta' => 31,
					'missing-group' => 31,
				],
			])
		;
		$this->folderHelper->method('getFolder')->with(10, 2)->willReturn($folder);

		$groups = [];
		foreach (['SPACE-GE-1' => 'WM-Espace01', 'SPACE-U-1' => 'U-Espace01', 'Marketing' => 'Marketing', 'Compta' => 'G-Compta'] as $gid => $displayName) {
			$group = $this->createMock(IGroup::class);
			$group->method('getGID')->willReturn($gid);
			$group->method('getDisplayName')->willReturn($displayName);
			// Formatting the groups is what get() does and this lookup avoids.
			$group->expects($this->never())->method('getUsers');
			$group->expects($this->never())->method('count');
			$groups[] = [$gid, $group];
		}
		$this->groupManager->method('get')->willReturnMap($groups);

		$this->assertSame(['Marketing'], $this->spaceManager->findAddedGroupIds(1));
	}

	public function testFindAddedGroupIdsOfAMissingWorkspace(): void {
		$this->spaceMapper->method('find')->willReturn(null);

		$this->assertSame([], $this->spaceManager->findAddedGroupIds(1));
	}

	public function testRemoveUsersFromWorkspace(): void {
		$spaceId = 1;
		$uids = ['user1', 'user2'];

		/** @var IUser&MockObject */
		$user1 = $this->createMock(IUser::class);
		/** @var IUser&MockObject */
		$user2 = $this->createMock(IUser::class);

		$this->userManager
			->expects($this->any())
			->method('get')
			->with(
				$this->logicalOr($this->equalTo('user1'), $this->equalTo('user2'))
			)
			->willReturnOnConsecutiveCalls($user1, $user2, $user1, $user2)
		;

		/** @var IGroup&MockObject */
		$userGroup = $this->createMock(IGroup::class);
		/** @var IGroup&MockObject */
		$managerGroup = $this->createMock(IGroup::class);

		$user1
			->expects($this->once())
			->method('getUID')
			->willReturn('user1')
		;

		$user2
			->expects($this->once())
			->method('getUID')
			->willReturn('user2')
		;

		$managerGroup
			->expects($this->exactly(2))
			->method('inGroup')
			->with(
				$this->logicalOr($user1, $user2)
			)
			->willReturnOnConsecutiveCalls(false, false)
		;

		/** @var IGroup&MockObject */
		$addedGroup = $this->createMock(IGroup::class);
		$addedGroup
			->expects($this->never())
			->method('removeUser')
		;

		$this->groupManager
			->expects($this->any())
			->method('get')
			->willReturnCallback(function ($gid) use ($userGroup, $managerGroup, $addedGroup) {
				if ($gid === 'SPACE-U-1') {
					return $userGroup;
				}
				if ($gid === 'SPACE-GE-1') {
					return $managerGroup;
				}
				if ($gid === 'Compta') {
					return $addedGroup;
				}
			})
		;

		$userGroup
			->expects($this->any())
			->method('inGroup')
			->with(
				$this->logicalOr($user1, $user2)
			)
			->willReturnOnConsecutiveCalls(true, true)
		;

		$userGroup
			->expects($this->any())
			->method('removeUser')
			->with(
				$this->logicalOr($user1, $user2)
			)
		;

		$managerGroup
			->expects($this->any())
			->method('removeUser')
			->with(
				$this->logicalOr($user1, $user2)
			)
		;

		/**
		 * @var MockObject&SpaceManager
		 *
		 * Mock only the get method.
		 */
		$spaceManagerPartial = $this->getMockBuilder(SpaceManager::class)
			->setConstructorArgs([
				$this->folderHelper,
				$this->rootFolder,
				$this->workspaceCheck,
				$this->userGroup,
				$this->adminUserGroup,
				$this->addedGroups,
				$this->folderStorageManagerHelper,
				$this->subGroup,
				$this->userManager,
				$this->spaceMapper,
				$this->conntectedGroupService,
				$this->logger,
				$this->userFormatter,
				$this->userService,
				$this->groupManager,
				$this->workspaceManagerGroup,
				$this->workspaceService,
				$this->colorCode,
				$this->userSession,
				$this->workspaceFormatter,
				$this->workspaceOcsFormatter,
				new ColorValidator(),
			])
			->onlyMethods(['get'])
			->getMock()
		;

		$spaceManagerPartial->expects($this->once())
			->method('get')
			->willReturn([
				// other data...
				'id' => $spaceId,
				'groups' => [
					'SPACE-U-1' => [],
					'SPACE-GE-1' => [],
					// A Nextcloud group, kept as its members are not the workspace's.
					'Compta' => ['displayName' => 'G-Compta'],
				]])
		;

		$spaceManagerPartial->removeUsersFromWorkspace($spaceId, $uids);
	}

	public function testAddUsersInWorkspace(): void {
		$spaceId = 1;
		$uids = ['user1', 'user2'];

		/** @var IUser&MockObject */
		$user1 = $this->createMock(IUser::class);
		/** @var IUser&MockObject */
		$user2 = $this->createMock(IUser::class);

		$this->userManager
			->expects($this->any())
			->method('get')
			->with(
				$this->logicalOr($this->equalTo('user1'), $this->equalTo('user2'))
			)
			->willReturnOnConsecutiveCalls($user1, $user2, $user1, $user2)
		;

		$groupUser = $this->createMock(IGroup::class);
		$groupWorkspaceManagerUser = $this->createMock(IGroup::class);

		$this->groupManager
			->expects($this->any())
			->method('get')
			->willReturn($groupUser, $groupWorkspaceManagerUser)
		;

		$groupFormatter = Mockery::mock(UserGroup::class);
		$groupFormatter
			->shouldReceive('get')
			->with($spaceId)
			->andReturn('SPACE-U-1')
		;

		/** @var IGroup&MockObject */
		$userGroup = $this->createMock(IGroup::class);

		$this->groupManager
			->expects($this->once())
			->method('get')
			->willReturn($userGroup)
		;

		$groupUser
			->expects($this->any())
			->method('addUser')
			->with($this->logicalOr($this->equalTo($user1), $this->equalTo($user2)))
		;

		$this->spaceManager->addUsersInWorkspace($spaceId, $uids);
	}

	public function testAddUserAsWorkspaceManager(): void {
		$spaceId = 4;
		$uid = 'user01';

		/** @var MockObject&IUser */
		$user = $this->createMock(IUser::class);

		$this->userManager
			->expects($this->once())
			->method('get')
			->with($uid)
			->willReturn($user)
		;

		$workspaceManagerGroupMock = Mockery::mock(WorkspaceManagerGroup::class);
		$workspaceManagerGroupMock
			->shouldReceive('get')
			->with($spaceId)
			->andReturn("SPACE-GE-{$spaceId}")
		;

		$userGroupMock = Mockery::mock(UserGroup::class);
		$userGroupMock
			->shouldReceive('get')
			->with($spaceId)
			->andReturn("SPACE-U-{$spaceId}")
		;

		/** @var MockObject&IGroup */
		$managerGroup = $this->createMock(IGroup::class);
		/** @var MockObject&IGroup */
		$userGroup = $this->createMock(IGroup::class);

		$this->groupManager
			->expects($this->exactly(2))
			->method('get')
			->willReturn($managerGroup, $userGroup)
		;

		$userGroup
			->expects($this->once())
			->method('inGroup')
			->willReturn(true)
		;

		$managerGroup
			->expects($this->once())
			->method('addUser')
			->with($user)
		;

		$this->adminUserGroup
			->expects($this->once())
			->method('addUser')
			->with($user)
		;

		$this->spaceManager->addUserAsWorkspaceManager($spaceId, $uid);
	}

	public function testAddUserAsWorkspaceManagerAddsUserToUserGroupWhenNotMember(): void {
		$user = $this->createMock(IUser::class);
		$managerGroup = $this->createMock(IGroup::class);
		$userGroup = $this->createMock(IGroup::class);

		$this->userManager->method('get')->willReturn($user);
		$this->groupManager->method('get')->willReturn($managerGroup, $userGroup);
		$userGroup->method('inGroup')->willReturn(false);

		$userGroup
			->expects($this->once())
			->method('addUser')
			->with($user)
		;

		$this->spaceManager->addUserAsWorkspaceManager(4, 'user01');
	}

	public function testAddUserAsWorkspaceManagerThrowsWhenUserDoesNotExist(): void {
		$this->userManager->method('get')->willReturn(null);

		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage("The user user01 doesn't exist.");

		$this->spaceManager->addUserAsWorkspaceManager(4, 'user01');
	}

	public function testAddUserAsWorkspaceManagerThrowsWhenAGroupIsMissing(): void {
		$this->userManager->method('get')->willReturn($this->createMock(IUser::class));
		$this->groupManager->method('get')->willReturn($this->createMock(IGroup::class), null);

		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('SPACE-GE-4 and SPACE-U-4 must both exist.');

		$this->spaceManager->addUserAsWorkspaceManager(4, 'user01');
	}

	public function testRemoveUsersFromSubGroup(): void {
		$user1 = $this->createMock(IUser::class);
		$user2 = $this->createMock(IUser::class);
		$user3 = $this->createMock(IUser::class);

		/** @var MockObject&IGroup */
		$group = $this->createMock(IGroup::class);

		$users = [
			$user1,
			$user2,
			$user3,
		];

		$group
			->expects($this->exactly(3))
			->method('removeUser')
		;

		$this->spaceManager->removeUsersFromSubGroup($group, $users);
	}

	public function testRemoveUsersFromWorkspaceManagerGroup(): void {
		$user1 = $this->createMock(IUser::class);
		$user2 = $this->createMock(IUser::class);
		$user3 = $this->createMock(IUser::class);

		/** @var MockObject&IGroup */
		$group = $this->createMock(IGroup::class);

		$users = [
			$user1,
			$user2,
			$user3,
		];

		$group
			->expects($this->exactly(3))
			->method('inGroup')
			->willReturn(true)
		;

		$group
			->expects($this->exactly(3))
			->method('removeUser')
		;

		$this->spaceManager->removeUsersFromWorkspaceManagerGroup($group, $users);
	}

	public function testAddUsersInWorkspaceThrowsExceptionForDoesntExistUsers(): void {
		$spaceId = 1;
		$uids = ['user1', 'user2', 'user42'];

		/** @var IUser&MockObject */
		$user1 = $this->createMock(IUser::class);
		/** @var IUser&MockObject */
		$user2 = $this->createMock(IUser::class);
		/** @var IUser|null */
		$user42 = null;

		$this->userManager
			->expects($this->any())
			->method('get')
			->with(
				$this->logicalOr($this->equalTo('user1'), $this->equalTo('user2'), $this->equalTo('user42'))
			)
			->willReturnOnConsecutiveCalls($user1, $user2, $user42)
		;

		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage("These users does not exist on your Nextcloud instance : \n- user42\n");

		$this->spaceManager->addUsersInWorkspace($spaceId, $uids);
	}

	public function testRemoveUsersFromUserGroup(): void {
		$managerGroupGid = 'SPACE-GE-1';
		$userGroupGid = 'SPACE-U-1';
		$space = [
			'id' => 1,
			'mount_point' => 'Espace01',
			'groups' => [
				'SPACE-GE-1' => [
					'gid' => 'SPACE-GE-1',
					'displayName' => 'WM-Espace01',
					'types' => [
						'Database'
					],
					'usersCount' => 0,
					'slug' => 'SPACE-GE-1'
				],
				'SPACE-U-1' => [
					'gid' => 'SPACE-U-1',
					'displayName' => 'U-Espace01',
					'types' => [
						'Database'
					],
					'usersCount' => 0,
					'slug' => 'SPACE-U-1'
				],
				'SPACE-G-HR-1' => [
					'gid' => 'SPACE-G-HR-1',
					'displayName' => 'G-HR-Espace01',
					'types' => [
						'Database'
					],
					'usersCount' => 0,
					'slug' => 'SPACE-G-HR-1'
				],
				'SPACE-G-Admin-1' => [
					'gid' => 'SPACE-G-Admin-1',
					'displayName' => 'G-Admin-Espace01',
					'types' => [
						'Database'
					],
					'usersCount' => 0,
					'slug' => 'SPACE-G-Admin-1'
				],
				// A Nextcloud group named like a subgroup: never looked up
				// below, so its members are left in it.
				'Compta' => [
					'gid' => 'Compta',
					'displayName' => 'G-Compta',
					'types' => [
						'Database'
					],
					'usersCount' => 0,
					'slug' => 'Compta'
				],
			],
			'quota' => -3,
			'size' => 0,
			'acl' => true,
			'manage' => [
				[
					'type' => 'group',
					'id' => 'SPACE-GE-1',
					'displayname' => 'WM-Espace01'
				]
			],
			'groupfolder_id' => 1,
			'name' => 'Espace01',
			'color_code' => '#5ca609',
			'usersCount' => 0,
			'users' => [],
			'added_groups' => []
		];

		$user01 = $this->createMock(IUser::class);
		$user02 = $this->createMock(IUser::class);
		$user03 = $this->createMock(IUser::class);
		$user04 = $this->createMock(IUser::class);

		$users = [
			$user01,
			$user02,
			$user03,
			$user04,
		];

		$managerGroup = $this->createMock(IGroup::class);
		/** @var IGroup&MockObject */
		$userGroup = $this->createMock(IGroup::class);
		$hrSubgroup = $this->createMock(IGroup::class);
		$adminSubGroup = $this->createMock(IGroup::class);

		$this->groupManager
			->expects($this->exactly(4))
			->method('get')
			->with(
				$this->logicalOr(
					$this->equalTo($managerGroupGid),
					$this->equalTo($userGroupGid),
					$this->equalTo('SPACE-G-HR-1'),
					$this->equalTo('SPACE-G-Admin-1'),
				)
			)
			->willReturn(
				$managerGroup,
				$userGroup,
				$hrSubgroup,
				$adminSubGroup,
			)
		;

		$userGroup
			->expects($this->exactly(4))
			->method('removeUser')
			->with(
				$this->logicalOr(
					$this->equalTo($user01),
					$this->equalTo($user02),
					$this->equalTo($user03),
					$this->equalTo($user04),
				)
			)
		;

		$hrSubgroup
			->expects($this->exactly(4))
			->method('removeUser')
			->with(
				$this->logicalOr(
					$this->equalTo($user01),
					$this->equalTo($user02),
					$this->equalTo($user03),
					$this->equalTo($user04),
				)
			)
		;

		$adminSubGroup
			->expects($this->exactly(4))
			->method('removeUser')
			->with(
				$this->logicalOr(
					$this->equalTo($user01),
					$this->equalTo($user02),
					$this->equalTo($user03),
					$this->equalTo($user04),
				)
			)
		;

		$this->spaceManager->removeUsersFromUserGroup($space, $userGroup, $users);
	}

	public function testAddUsersToGroup(): void {
		/** @var IGroup&MockObject */
		$group = $this->createMock(IGroup::class);

		$user1 = $this->createMock(IUser::class);
		$user2 = $this->createMock(IUser::class);
		$user3 = $this->createMock(IUser::class);
		$user4 = $this->createMock(IUser::class);

		$users = [
			$user1,
			$user2,
			$user3,
			$user4,
		];

		$group
			->expects($this->exactly(4))
			->method('addUser')
			->with(
				$this->logicalOr(
					$this->equalTo($user1),
					$this->equalTo($user2),
					$this->equalTo($user3),
					$this->equalTo($user4),
				)
			)
		;

		$this->spaceManager->addUsersToGroup($group, $users);
	}

	public function testAddUsersToSubGroup(): void {
		/** @var IGroup&MockObject */
		$group = $this->createMock(IGroup::class);

		$user1 = $this->createMock(IUser::class);
		$user2 = $this->createMock(IUser::class);
		$user3 = $this->createMock(IUser::class);
		$user4 = $this->createMock(IUser::class);

		$users = [
			$user1,
			$user2,
			$user3,
			$user4,
		];

		$workspace = [
			'id' => 1,
			'mount_point' => 'Espace01',
			'groups' => [
				'SPACE-GE-1' => [
					'gid' => 'SPACE-GE-1',
					'displayName' => 'WM-Espace01',
					'types' => [
						'Database'
					],
					'usersCount' => 0,
					'slug' => 'SPACE-GE-1'
				],
				'SPACE-U-1' => [
					'gid' => 'SPACE-U-1',
					'displayName' => 'U-Espace01',
					'types' => [
						'Database'
					],
					'usersCount' => 8,
					'slug' => 'SPACE-U-1'
				],
				'SPACE-G-Talk-1' => [
					'gid' => 'SPACE-G-Talk-1',
					'displayName' => 'G-Talk-Espace01',
					'types' => [
						'Database'
					],
					'usersCount' => 0,
					'slug' => 'SPACE-G-Talk-1'
				]
			],
			'quota' => -3,
			'size' => 0,
			'acl' => true,
			'manage' => [
				[
					'type' => 'group',
					'id' => 'SPACE-GE-1',
					'displayname' => 'WM-Espace01'
				]
			],
			'groupfolder_id' => 1,
			'name' => 'Espace01',
			'color_code' => '#ac1a8e',
			'usersCount' => 8,
			'users' => [],
			'added_groups' => []
		];

		$group
			->expects($this->exactly(4))
			->method('addUser')
			->with(
				$this->logicalOr(
					$this->equalTo($user1),
					$this->equalTo($user2),
					$this->equalTo($user3),
					$this->equalTo($user4),
				)
			)
		;

		$userGroup = $this->createMock(IGroup::class);

		$this->groupManager
			->expects($this->once())
			->method('get')
			->willReturn($userGroup)
		;

		$group
			->expects($this->exactly(4))
			->method('addUser')
			->with(
				$this->logicalOr(
					$this->equalTo($user1),
					$this->equalTo($user2),
					$this->equalTo($user3),
					$this->equalTo($user4),
				)
			)
		;

		$userGroup
			->expects($this->exactly(4))
			->method('addUser')
			->with(
				$this->logicalOr(
					$this->equalTo($user1),
					$this->equalTo($user2),
					$this->equalTo($user3),
					$this->equalTo($user4),
				)
			)
		;

		$this->spaceManager->addUsersToSubGroup($workspace, $group, $users);
	}

	public function testAddUsersToSubGroupWithUserGroupDoesNotExist(): void {
		/** @var IGroup&MockObject */
		$group = $this->createMock(IGroup::class);

		$user1 = $this->createMock(IUser::class);
		$user2 = $this->createMock(IUser::class);
		$user3 = $this->createMock(IUser::class);
		$user4 = $this->createMock(IUser::class);

		$users = [
			$user1,
			$user2,
			$user3,
			$user4,
		];

		$workspace = [
			'id' => 1,
			'mount_point' => 'Espace01',
			'groups' => [
				'SPACE-GE-1' => [
					'gid' => 'SPACE-GE-1',
					'displayName' => 'WM-Espace01',
					'types' => [
						'Database'
					],
					'usersCount' => 0,
					'slug' => 'SPACE-GE-1'
				],
				'SPACE-U-1' => [
					'gid' => 'SPACE-U-1',
					'displayName' => 'U-Espace01',
					'types' => [
						'Database'
					],
					'usersCount' => 8,
					'slug' => 'SPACE-U-1'
				],
				'SPACE-G-Talk-1' => [
					'gid' => 'SPACE-G-Talk-1',
					'displayName' => 'G-Talk-Espace01',
					'types' => [
						'Database'
					],
					'usersCount' => 0,
					'slug' => 'SPACE-G-Talk-1'
				]
			],
			'quota' => -3,
			'size' => 0,
			'acl' => true,
			'manage' => [
				[
					'type' => 'group',
					'id' => 'SPACE-GE-1',
					'displayname' => 'WM-Espace01'
				]
			],
			'groupfolder_id' => 1,
			'name' => 'Espace01',
			'color_code' => '#ac1a8e',
			'usersCount' => 8,
			'users' => [],
			'added_groups' => []
		];

		$userGroup = null;

		$this->groupManager
			->expects($this->once())
			->method('get')
			->willReturn($userGroup)
		;

		$this->expectException(NotFoundException::class);

		$this->spaceManager->addUsersToSubGroup($workspace, $group, $users);
	}

	public function testAddUsersToWorkspaceManagerGroup(): void {
		/** @var IGroup&MockObject */
		$group = $this->createMock(IGroup::class);

		$user1 = $this->createMock(IUser::class);
		$user2 = $this->createMock(IUser::class);
		$user3 = $this->createMock(IUser::class);
		$user4 = $this->createMock(IUser::class);

		$users = [
			$user1,
			$user2,
			$user3,
			$user4,
		];

		$workspace = [
			'id' => 1,
			'mount_point' => 'Espace01',
			'groups' => [
				'SPACE-GE-1' => [
					'gid' => 'SPACE-GE-1',
					'displayName' => 'WM-Espace01',
					'types' => [
						'Database'
					],
					'usersCount' => 0,
					'slug' => 'SPACE-GE-1'
				],
				'SPACE-U-1' => [
					'gid' => 'SPACE-U-1',
					'displayName' => 'U-Espace01',
					'types' => [
						'Database'
					],
					'usersCount' => 8,
					'slug' => 'SPACE-U-1'
				],
				'SPACE-G-Talk-1' => [
					'gid' => 'SPACE-G-Talk-1',
					'displayName' => 'G-Talk-Espace01',
					'types' => [
						'Database'
					],
					'usersCount' => 0,
					'slug' => 'SPACE-G-Talk-1'
				]
			],
			'quota' => -3,
			'size' => 0,
			'acl' => true,
			'manage' => [
				[
					'type' => 'group',
					'id' => 'SPACE-GE-1',
					'displayname' => 'WM-Espace01'
				]
			],
			'groupfolder_id' => 1,
			'name' => 'Espace01',
			'color_code' => '#ac1a8e',
			'usersCount' => 8,
			'users' => [],
			'added_groups' => []
		];

		$group
			->expects($this->exactly(4))
			->method('addUser')
			->with(
				$this->logicalOr(
					$this->equalTo($user1),
					$this->equalTo($user2),
					$this->equalTo($user3),
					$this->equalTo($user4),
				)
			)
		;

		$userGroup = $this->createMock(IGroup::class);
		$workspaceManagerGroup = $this->createMock(IGroup::class);

		$userGroupGid = 'SPACE-U-1';
		$workspaceManagerGid = 'WorkspacesManagers';

		$this->groupManager
			->expects($this->exactly(2))
			->method('get')
			->with(
				$this->logicalOr(
					$this->equalTo($userGroupGid),
					$this->equalTo($workspaceManagerGid),
				)
			)
			->willReturn(
				$userGroup,
				$workspaceManagerGroup,
			)
		;

		$group
			->expects($this->exactly(4))
			->method('addUser')
			->with(
				$this->logicalOr(
					$this->equalTo($user1),
					$this->equalTo($user2),
					$this->equalTo($user3),
					$this->equalTo($user4),
				)
			)
		;

		$userGroup
			->expects($this->exactly(4))
			->method('addUser')
			->with(
				$this->logicalOr(
					$this->equalTo($user1),
					$this->equalTo($user2),
					$this->equalTo($user3),
					$this->equalTo($user4),
				)
			)
		;

		$workspaceManagerGroup
			->expects($this->exactly(4))
			->method('addUser')
			->with(
				$this->logicalOr(
					$this->equalTo($user1),
					$this->equalTo($user2),
					$this->equalTo($user3),
					$this->equalTo($user4),
				)
			)
		;

		$this->spaceManager->addUsersToWorkspaceManagerGroup($workspace, $group, $users);
	}

	public function testRenameWorkspace(): void {
		$spaceId = 1;
		$folderId = 10;
		$newSpaceName = 'SpaceOne';

		$space = $this->createMock(Space::class);
		$space->method('getGroupfolderId')->willReturn($folderId);

		$this->spaceMapper
			->expects($this->once())
			->method('find')
			->with($spaceId)
			->willReturn($space)
		;

		$this->workspaceCheck
			->expects($this->once())
			->method('containSpecialChar')
			->with($newSpaceName)
			->willReturn(false)
		;

		$this->workspaceCheck
			->expects($this->once())
			->method('isExist')
			->with($newSpaceName)
			->willReturn(false)
		;

		$this->folderHelper
			->expects($this->once())
			->method('renameFolder')
			->with($folderId, $newSpaceName)
		;

		$this->spaceMapper
			->expects($this->once())
			->method('updateSpaceName')
			->with($newSpaceName, $spaceId)
		;

		$this->assertSame($newSpaceName, $this->spaceManager->rename($spaceId, ' ' . $newSpaceName . ' '));
	}

	public function testRenameWorkspaceWithSpecialCharacter(): void {
		$spaceId = 1;
		$newSpaceName = 'Space/One';

		$this->spaceMapper
			->expects($this->once())
			->method('find')
			->with($spaceId)
			->willReturn($this->createMock(Space::class))
		;

		$this->workspaceCheck
			->expects($this->once())
			->method('containSpecialChar')
			->with($newSpaceName)
			->willReturn(true)
		;

		$this->expectException(WorkspaceNameSpecialCharException::class);
		$this->expectExceptionMessage('');
		$this->expectExceptionCode(Http::STATUS_BAD_REQUEST);
		$this->spaceManager->rename($spaceId, $newSpaceName);
	}

	public function testRenameWorkspaceWithDuplicateName(): void {
		$spaceId = 1;
		$newSpaceName = 'SpaceOne';

		$this->spaceMapper
			->expects($this->once())
			->method('find')
			->with($spaceId)
			->willReturn($this->createMock(Space::class))
		;

		$this->workspaceCheck
			->expects($this->once())
			->method('containSpecialChar')
			->with($newSpaceName)
			->willReturn(false)
		;

		$this->workspaceCheck
			->expects($this->once())
			->method('isExist')
			->with($newSpaceName)
			->willReturn(true)
		;

		$this->expectException(SpacenameExistException::class);
		$this->expectExceptionMessage('');
		$this->expectExceptionCode(Http::STATUS_CONFLICT);
		$this->spaceManager->rename($spaceId, $newSpaceName);
	}

	public function testRenameWorkspaceThatDoesNotExist(): void {
		$spaceId = 1;

		$this->spaceMapper
			->expects($this->once())
			->method('find')
			->with($spaceId)
			->willReturn(null)
		;

		$this->folderHelper
			->expects($this->never())
			->method('renameFolder')
		;

		$this->expectException(NotFoundException::class);
		$this->spaceManager->rename($spaceId, 'SpaceOne');
	}

	/**
	 * Sets the display prefixes of the user and manager groups, which
	 * GroupsWorkspace keeps in static properties.
	 */
	private function setDisplayPrefixes(string $userPrefix, string $managerPrefix): void {
		$appConfig = $this->createMock(IAppConfig::class);
		$appConfig
			->method('getAppValue')
			->willReturnCallback(fn (string $key) => $key === 'DISPLAY_PREFIX_USER_GROUP' ? $userPrefix : $managerPrefix)
		;

		new UserGroup($this->groupManager, $appConfig);
	}

	/**
	 * Workspace 1, named Espace01, as get() returns it.
	 */
	private function workspaceToRename(): array {
		$groups = [
			'SPACE-U-1' => 'U-Espace01',
			// A manager group named before 3.0.
			'SPACE-GE-1' => 'GE-Espace01',
			'SPACE-G-HR-1' => 'G-HR-Espace01',
			// A subgroup created before 3.0.
			'Finance-1' => 'G-Finance-Espace01',
			// A subgroup renamed by hand.
			'SPACE-G-Legal-1' => 'G-Legal',
			// An added group whose name starts with G-.
			'Compta' => 'G-Compta-Espace01',
		];

		$formatted = [];
		foreach ($groups as $gid => $displayName) {
			$formatted[$gid] = ['gid' => $gid, 'displayName' => $displayName];
		}

		return ['id' => 1, 'name' => 'Espace01', 'groups' => $formatted];
	}

	/**
	 * @return array<string, IGroup&MockObject>
	 */
	private function mockGroupsToRename(): array {
		$groups = [];
		foreach (array_keys($this->workspaceToRename()['groups']) as $gid) {
			$groups[$gid] = $this->createMock(IGroup::class);
		}

		$this->groupManager->method('get')->willReturnCallback(fn (string $gid) => $groups[$gid] ?? null);

		return $groups;
	}

	public function testRenameOwnGroupsRenamesTheWorkspacesOwnGroups(): void {
		// Set here: another test may have left other prefixes behind.
		$this->setDisplayPrefixes('U-', 'WM-');
		$groups = $this->mockGroupsToRename();

		$expected = [
			'SPACE-U-1' => 'U-Espace02',
			'SPACE-GE-1' => 'WM-Espace02',
			'SPACE-G-HR-1' => 'G-HR-Espace02',
			'Finance-1' => 'G-Finance-Espace02',
		];
		foreach ($expected as $gid => $displayName) {
			$groups[$gid]->expects($this->once())->method('setDisplayName')->with($displayName);
		}
		// Not named after the workspace, or not one of its own groups.
		$groups['SPACE-G-Legal-1']->expects($this->never())->method('setDisplayName');
		$groups['Compta']->expects($this->never())->method('setDisplayName');

		$this->assertSame($expected, $this->spaceManager->renameOwnGroups($this->workspaceToRename(), 'Espace02'));
	}

	public function testRenameOwnGroupsUsesTheConfiguredPrefixes(): void {
		$groups = $this->mockGroupsToRename();

		$groups['SPACE-U-1']->expects($this->once())->method('setDisplayName')->with('Members-Espace02');
		$groups['SPACE-GE-1']->expects($this->once())->method('setDisplayName')->with('Admins-Espace02');

		$this->setDisplayPrefixes('Members-', 'Admins-');
		try {
			$this->spaceManager->renameOwnGroups($this->workspaceToRename(), 'Espace02');
		} finally {
			$this->setDisplayPrefixes('U-', 'WM-');
		}
	}

	public function testRenameOwnGroupsSkipsAGroupThatNoLongerExists(): void {
		$this->groupManager->method('get')->willReturn(null);

		$this->assertSame([], $this->spaceManager->renameOwnGroups($this->workspaceToRename(), 'Espace02'));
	}

	/**
	 * get() is not mocked: remove() must read the groupfolder id
	 * from what WorkspaceFormatter really returns.
	 */
	public function testRemoveWorkspace(): void {
		$spaceId = 1;
		$folderId = 10;

		$space = new Space();
		$space->setSpaceId($spaceId);
		$space->setGroupfolderId($folderId);
		$space->setSpaceName('Espace01');
		$space->setColorCode('#46221f');

		$this->spaceMapper
			->method('find')
			->with($spaceId)
			->willReturn($space)
		;

		$this->rootFolder
			->method('getRootFolderStorageId')
			->willReturn(2)
		;

		$folder = $this->createMock('OCA\GroupFolders\Folder\FolderWithMappingsAndCache');
		$folder
			->method('toArray')
			->willReturn([
				'groups' => [
					'SPACE-GE-1' => 31,
					'SPACE-U-1' => 31,
					'Compta' => 31,
				],
				'root_cache_entry' => null,
			])
		;

		$this->folderHelper
			->method('getFolder')
			->with($folderId, 2)
			->willReturn($folder)
		;

		$manager = $this->createMock(IUser::class);
		$manager->method('getUID')->willReturn('bob');
		$this->userService->method('canRemoveWorkspaceManagers')->with($manager)->willReturn(true);
		$this->adminUserGroup->expects($this->once())->method('removeUser')->with($manager);

		$groups = [];
		foreach (['SPACE-GE-1', 'SPACE-U-1'] as $gid) {
			$group = $this->createMock(IGroup::class);
			$group->method('getGID')->willReturn($gid);
			$group->expects($this->once())->method('delete');
			if ($gid === 'SPACE-GE-1') {
				$group->method('getUsers')->willReturn([$manager]);
			}
			$groups[] = [$gid, $group];
		}

		// A Nextcloud group whose name makes it look like a subgroup.
		$addedGroup = $this->createMock(IGroup::class);
		$addedGroup->method('getGID')->willReturn('Compta');
		$addedGroup->method('getDisplayName')->willReturn('G-Compta');
		$addedGroup->expects($this->never())->method('delete');
		$groups[] = ['Compta', $addedGroup];

		$this->groupManager
			->method('get')
			->willReturnMap($groups)
		;

		$this->spaceMapper
			->expects($this->once())
			->method('deleteSpace')
			->with($spaceId)
		;

		$this->folderStorageManagerHelper
			->expects($this->once())
			->method('deleteStoragesForFolder')
			->with($folder)
		;

		$this->folderHelper
			->expects($this->once())
			->method('removeFolder')
			->with($folderId)
		;

		$spaceManager = new SpaceManager(
			$this->folderHelper,
			$this->rootFolder,
			$this->workspaceCheck,
			$this->userGroup,
			$this->adminUserGroup,
			$this->addedGroups,
			$this->folderStorageManagerHelper,
			$this->subGroup,
			$this->userManager,
			$this->spaceMapper,
			$this->conntectedGroupService,
			$this->logger,
			$this->userFormatter,
			$this->userService,
			$this->groupManager,
			$this->workspaceManagerGroup,
			$this->workspaceService,
			$this->colorCode,
			$this->userSession,
			new WorkspaceFormatter(
				new WorkspaceGroupsResolver($this->groupManager, $this->logger),
				$this->userService,
			),
			$this->workspaceOcsFormatter,
			new ColorValidator(),
		);

		$spaceManager->remove((string)$spaceId);
	}

	public function testSetsAValidColor(): void {
		$space = new Space();
		$this->spaceMapper
			->expects($this->once())
			->method('updateColorCode')
			->with('#5ca609', 3)
			->willReturn($space);

		$this->assertSame($space, $this->spaceManager->setColor(3, '#5ca609'));
	}

	/**
	 * setColor() is the only place a color is written: an invalid one must
	 * never reach the database, whichever route or command calls it.
	 */
	public function testNeverStoresAnInvalidColor(): void {
		$this->spaceMapper->expects($this->never())->method('updateColorCode');

		$this->expectException(InvalidParamException::class);

		$this->spaceManager->setColor(3, 'red; background: url(https://example.com/x.png)');
	}
}
