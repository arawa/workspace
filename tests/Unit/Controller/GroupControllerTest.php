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

use OCA\Workspace\Controller\GroupController;
use OCA\Workspace\Db\GroupFoldersGroupsMapper;
use OCA\Workspace\Exceptions\Notifications\GroupCheckFailedException;
use OCA\Workspace\Group\Admin\AdminUserGroup;
use OCA\Workspace\Service\Group\GroupAttachmentPolicy;
use OCA\Workspace\Service\Group\GroupsWorkspaceService;
use OCA\Workspace\Service\User\UserFormatter;
use OCA\Workspace\Service\User\UserWorkspace;
use OCA\Workspace\Service\UserService;
use OCA\Workspace\Share\Group\GroupMembersOnlyChecker;
use OCA\Workspace\Share\Group\ShareMembersOnlyFilter;
use OCA\Workspace\Space\SpaceManager;
use OCP\AppFramework\Http;
use OCP\Collaboration\Collaborators\ISearch;
use OCP\IGroup;
use OCP\IGroupManager;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserManager;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class GroupControllerTest extends TestCase {

	private MockObject&GroupsWorkspaceService $groupsWorkspace;
	private MockObject&IGroupManager $groupManager;
	private MockObject&SpaceManager $spaceManager;
	private MockObject&IUserManager $userManager;
	private MockObject&ISearch $collaboratorSearch;
	private MockObject&LoggerInterface $logger;
	private MockObject&UserFormatter $userFormatter;
	private MockObject&UserService $userService;
	private MockObject&UserWorkspace $userWorkspace;
	private MockObject&GroupMembersOnlyChecker $groupMembersOnlyChecker;
	private MockObject&ShareMembersOnlyFilter $shareMembersOnlyFilter;
	private MockObject&GroupFoldersGroupsMapper $groupFoldersGroupsMapper;
	private MockObject&IL10N $translate;
	private MockObject&AdminUserGroup $adminUserGroup;

	private GroupController $controller;

	public function setUp(): void {
		parent::setUp();

		$this->groupsWorkspace = $this->createMock(GroupsWorkspaceService::class);
		$this->groupManager = $this->createMock(IGroupManager::class);
		$this->spaceManager = $this->createMock(SpaceManager::class);
		$this->userManager = $this->createMock(IUserManager::class);
		$this->collaboratorSearch = $this->createMock(ISearch::class);
		$this->logger = $this->createMock(LoggerInterface::class);
		$this->userFormatter = $this->createMock(UserFormatter::class);
		$this->userService = $this->createMock(UserService::class);
		$this->userWorkspace = $this->createMock(UserWorkspace::class);
		$this->groupMembersOnlyChecker = $this->createMock(GroupMembersOnlyChecker::class);
		$this->shareMembersOnlyFilter = $this->createMock(ShareMembersOnlyFilter::class);
		$this->groupFoldersGroupsMapper = $this->createMock(GroupFoldersGroupsMapper::class);
		$this->translate = $this->createMock(IL10N::class);
		$this->adminUserGroup = $this->createMock(AdminUserGroup::class);
		$this->translate->method('t')->willReturnCallback(fn (string $text) => "translated: {$text}");

		$this->controller = new GroupController(
			$this->groupsWorkspace,
			$this->groupManager,
			$this->spaceManager,
			$this->userManager,
			$this->collaboratorSearch,
			$this->logger,
			$this->userFormatter,
			$this->userService,
			$this->userWorkspace,
			$this->groupMembersOnlyChecker,
			$this->shareMembersOnlyFilter,
			// The real policy, on a mocked mapper: the attachment rule itself is exercised.
			new GroupAttachmentPolicy($this->groupFoldersGroupsMapper),
			$this->translate,
			$this->adminUserGroup,
		);
	}

	private function workspace(): array {
		return [
			'id' => 1,
			'name' => 'Espace01',
			'groups' => [
				'SPACE-GE-1' => [
					'gid' => 'SPACE-GE-1',
					'displayName' => 'WM-Espace01',
				],
				'SPACE-U-1' => [
					'gid' => 'SPACE-U-1',
					'displayName' => 'U-Espace01',
				],
				'SPACE-G-HR-1' => [
					'gid' => 'SPACE-G-HR-1',
					'displayName' => 'HR',
				],
			],
		];
	}

	private function mockUser(string $uid): IUser&MockObject {
		/** @var IUser&MockObject */
		$user = $this->createMock(IUser::class);
		$user
			->expects($this->any())
			->method('getUID')
			->willReturn($uid)
		;

		$this->userManager
			->expects($this->once())
			->method('get')
			->with($uid)
			->willReturn($user)
		;

		return $user;
	}

	/**
	 * Returns the groups of the workspace and the WorkspacesManagers group, keyed by gid.
	 * The user is a member of the groups listed in $userGids.
	 * The groups listed in $missingGids do not exist.
	 *
	 * @return array<string, IGroup&MockObject>
	 */
	private function mockGroups(array $userGids, array $missingGids = []): array {
		$groups = [];
		$gids = [...array_keys($this->workspace()['groups']), 'WorkspacesManagers'];
		foreach (array_diff($gids, $missingGids) as $gid) {
			$group = $this->createMock(IGroup::class);
			$group
				->expects($this->any())
				->method('getGID')
				->willReturn($gid)
			;
			$groups[$gid] = $group;
		}

		$this->groupManager
			->expects($this->any())
			->method('isInGroup')
			->willReturnCallback(fn (string $uid, string $gid) => in_array($gid, $userGids, true))
		;

		$this->groupManager
			->expects($this->any())
			->method('groupExists')
			->willReturnCallback(fn (string $gid) => isset($groups[$gid]))
		;

		$this->groupManager
			->expects($this->any())
			->method('get')
			->willReturnCallback(fn (string $gid) => $groups[$gid] ?? null)
		;

		return $groups;
	}

	public function testRemoveUserFromWorkspaceRemovesUserFromItsWorkspaceGroups(): void {
		$this->spaceManager->method('get')->with(1)->willReturn($this->workspace());
		$user = $this->mockUser('user01');
		$groups = $this->mockGroups(['SPACE-U-1', 'SPACE-G-HR-1']);

		$groups['SPACE-U-1']
			->expects($this->once())
			->method('removeUser')
			->with($user)
		;

		$groups['SPACE-G-HR-1']
			->expects($this->once())
			->method('removeUser')
			->with($user)
		;

		$groups['SPACE-GE-1']
			->expects($this->never())
			->method('removeUser')
		;

		$this->userService
			->expects($this->once())
			->method('canRemoveWorkspaceManagers')
			->with($user)
			->willReturn(false)
		;

		$this->adminUserGroup
			->expects($this->never())
			->method('removeUser')
		;

		$actual = $this->controller->removeUserFromWorkspace(1, 'user01');

		$this->assertEquals(
			[
				'statuscode' => Http::STATUS_NO_CONTENT,
				'user' => 'user01',
				'groups' => [
					'SPACE-U-1',
					'SPACE-G-HR-1',
				],
			],
			$actual->getData()
		);
	}

	public function testRemoveUserFromWorkspaceReadsTheGroupsFromTheServer(): void {
		// The groups to empty are those the server knows for the workspace of
		// the route, whatever the client could send.
		$this->spaceManager->method('get')->with(1)->willReturn([
			'id' => 1,
			'groups' => ['SPACE-U-1' => []],
		]);

		$user = $this->mockUser('user01');
		$groups = $this->mockGroups(['SPACE-U-1', 'SPACE-G-HR-1']);

		$groups['SPACE-U-1']->expects($this->once())->method('removeUser')->with($user);
		$groups['SPACE-G-HR-1']->expects($this->never())->method('removeUser');

		$this->userService->method('canRemoveWorkspaceManagers')->willReturn(false);

		$actual = $this->controller->removeUserFromWorkspace(1, 'user01');

		$this->assertSame(['SPACE-U-1'], $actual->getData()['groups']);
	}

	public function testRemoveLastWorkspaceManagerFromWorkspaceAlsoRemovesItFromWorkspacesManagers(): void {
		$this->spaceManager->method('get')->with(1)->willReturn($this->workspace());
		$user = $this->mockUser('user01');
		$groups = $this->mockGroups(['SPACE-GE-1', 'SPACE-U-1']);

		$groups['SPACE-GE-1']
			->expects($this->once())
			->method('removeUser')
			->with($user)
		;

		$groups['SPACE-U-1']
			->expects($this->once())
			->method('removeUser')
			->with($user)
		;

		$this->userService
			->expects($this->once())
			->method('canRemoveWorkspaceManagers')
			->with($user)
			->willReturn(true)
		;

		$this->adminUserGroup
			->expects($this->once())
			->method('removeUser')
			->with($user)
		;

		$actual = $this->controller->removeUserFromWorkspace(1, 'user01');

		$this->assertEquals(
			[
				'statuscode' => Http::STATUS_NO_CONTENT,
				'user' => 'user01',
				'groups' => [
					'SPACE-GE-1',
					'SPACE-U-1',
					'WorkspacesManagers',
				],
			],
			$actual->getData()
		);
	}

	public function testRemoveUserFromWorkspaceThrowsExceptionWhenAGroupDoesNotExist(): void {
		$this->spaceManager->method('get')->with(1)->willReturn($this->workspace());
		$this->mockUser('user01');
		$groups = $this->mockGroups(['SPACE-U-1', 'SPACE-G-HR-1'], ['SPACE-G-HR-1']);

		$groups['SPACE-U-1']
			->expects($this->never())
			->method('removeUser')
		;

		$this->adminUserGroup
			->expects($this->never())
			->method('removeUser')
		;

		$this->expectException(\Exception::class);
		$this->expectExceptionMessage('The SPACE-G-HR-1 group does not exist');

		$this->controller->removeUserFromWorkspace(1, 'user01');
	}

	/**
	 * The workspace 1 as SpaceManager::get() returns it: its own groups in
	 * `groups`, the borrowed ones in `added_groups`.
	 */
	private function mockSpaceOne(): void {
		$this->spaceManager
			->method('get')
			->with(1)
			->willReturn([
				'id' => 1,
				'name' => 'Espace01',
				'groupfolderId' => 10,
				'groups' => ['SPACE-GE-1' => [], 'SPACE-U-1' => [], 'SPACE-G-HR-1' => []],
				'added_groups' => (object)['Marketing' => []],
			])
		;
	}

	private function mockGroup(string $gid, ?string $displayName = null): IGroup&MockObject {
		$group = $this->createMock(IGroup::class);
		$group->method('getGID')->willReturn($gid);
		$group->method('getDisplayName')->willReturn($displayName ?? $gid);

		return $group;
	}

	/**
	 * @dataProvider groupOutsideTheWorkspaceProvider
	 */
	public function testAddUserRefusesAGroupOutsideTheWorkspace(string $gid): void {
		$this->mockSpaceOne();

		$this->groupManager
			->expects($this->never())
			->method('get')
		;

		$actual = $this->controller->addUser('1', $gid, 'user01');

		$this->assertSame(Http::STATUS_FORBIDDEN, $actual->getStatus());
	}

	/**
	 * @dataProvider groupOutsideTheWorkspaceProvider
	 */
	public function testRenameRefusesAGroupOutsideTheWorkspace(string $gid): void {
		$this->mockSpaceOne();

		$this->groupManager
			->expects($this->never())
			->method('get')
		;

		$actual = $this->controller->rename('New name', $gid, 1);

		$this->assertSame(Http::STATUS_FORBIDDEN, $actual->getStatus());
	}

	public static function groupOutsideTheWorkspaceProvider(): array {
		return [
			'a group of another workspace' => ['SPACE-GE-2'],
			'a group added to the workspace' => ['Marketing'],
			'the Nextcloud administrators' => ['admin'],
			'the General Managers' => ['GeneralManager'],
			'a display name instead of a gid' => ['G-HR-Espace01'],
		];
	}

	public function testAddUserRefusesAPrivilegedGroupEvenListedInTheWorkspace(): void {
		// A privileged group could already sit in a workspace's groups through
		// data written before this fix: it must be refused regardless.
		$this->spaceManager
			->method('get')
			->with(1)
			->willReturn(['id' => 1, 'name' => 'Espace01', 'groups' => ['admin' => []], 'added_groups' => (object)[]])
		;

		$actual = $this->controller->addUser('1', 'admin', 'user01');

		$this->assertSame(Http::STATUS_FORBIDDEN, $actual->getStatus());
	}

	public function testAddUserAddsTheUserToAGroupOfTheWorkspace(): void {
		$this->mockSpaceOne();

		$user = $this->mockUser('user01');
		$subgroup = $this->mockGroup('SPACE-G-HR-1');
		$userGroup = $this->mockGroup('SPACE-U-1');

		$this->groupManager
			->method('get')
			->willReturnMap([
				['SPACE-G-HR-1', $subgroup],
				['SPACE-U-1', $userGroup],
			])
		;

		$subgroup->expects($this->once())->method('addUser')->with($user);
		$userGroup->expects($this->once())->method('addUser')->with($user);

		$actual = $this->controller->addUser('1', 'SPACE-G-HR-1', 'user01');

		$this->assertSame(Http::STATUS_CREATED, $actual->getStatus());
	}

	public function testRenameRenamesAGroupOfTheWorkspace(): void {
		$this->mockSpaceOne();

		$subgroup = $this->mockGroup('SPACE-G-HR-1', 'G-HR-Espace01');
		$subgroup->method('getBackendNames')->willReturn(['Database']);
		$subgroup->method('count')->willReturn(0);

		$this->groupManager->method('search')->willReturn([]);
		$this->groupManager->method('get')->with('SPACE-G-HR-1')->willReturn($subgroup);

		$subgroup->expects($this->once())->method('setDisplayName')->with('G-Finance-Espace01');

		$actual = $this->controller->rename('G-Finance-Espace01', 'SPACE-G-HR-1', 1);

		$this->assertSame(Http::STATUS_OK, $actual->getStatus());
	}

	public function testAttachGroupToSpaceAcceptsANewSubgroup(): void {
		// The frontend creates a subgroup (group#create), then attaches it.
		$this->mockSpaceOne();

		$this->groupManager->method('get')->with('SPACE-G-Finance-1')
			->willReturn($this->mockGroup('SPACE-G-Finance-1', 'G-Finance-Espace01'));

		$this->groupFoldersGroupsMapper->method('isGroupAppliedToAGroupfolder')
			->with('SPACE-G-Finance-1')
			->willReturn(false);

		$this->spaceManager->expects($this->once())->method('attachGroup')->with(10, 'SPACE-G-Finance-1');

		$actual = $this->controller->attachGroupToSpace(1, 'SPACE-G-Finance-1');

		$this->assertSame(Http::STATUS_ACCEPTED, $actual->getStatus());
	}

	public function testAttachGroupToSpaceAcceptsAnOrdinaryGroup(): void {
		$this->mockSpaceOne();

		$this->groupManager->method('get')->with('Marketing')->willReturn($this->mockGroup('Marketing'));

		$this->spaceManager->expects($this->once())->method('attachGroup')->with(10, 'Marketing');

		$actual = $this->controller->attachGroupToSpace(1, 'Marketing');

		$this->assertSame(Http::STATUS_ACCEPTED, $actual->getStatus());
	}

	public function testAttachGroupToSpaceRefusesAWorkspaceGroupAlreadyAttached(): void {
		$this->groupManager->method('get')->with('SPACE-GE-2')
			->willReturn($this->mockGroup('SPACE-GE-2', 'WM-Espace02'));

		$this->groupFoldersGroupsMapper->method('isGroupAppliedToAGroupfolder')
			->with('SPACE-GE-2')
			->willReturn(true);

		$this->spaceManager->expects($this->never())->method('attachGroup');

		$actual = $this->controller->attachGroupToSpace(1, 'SPACE-GE-2');

		$this->assertSame(Http::STATUS_FORBIDDEN, $actual->getStatus());
	}

	/**
	 * @dataProvider privilegedGidProvider
	 */
	public function testAttachGroupToSpaceRefusesAPrivilegedGroup(string $gid): void {
		$this->groupManager->method('get')->with($gid)->willReturn($this->mockGroup($gid));

		$this->spaceManager->expects($this->never())->method('attachGroup');

		$actual = $this->controller->attachGroupToSpace(1, $gid);

		$this->assertSame(Http::STATUS_FORBIDDEN, $actual->getStatus());
	}

	public static function privilegedGidProvider(): array {
		return [
			'the Nextcloud administrators' => ['admin'],
			'the General Managers' => ['GeneralManager'],
			'the Workspaces Managers' => ['WorkspacesManagers'],
		];
	}

	public function testAttachGroupToSpaceAnswersNotFoundForAnUnknownGroup(): void {
		$this->groupManager->method('get')->willReturn(null);

		$this->spaceManager->expects($this->never())->method('attachGroup');

		$actual = $this->controller->attachGroupToSpace(1, 'Nowhere');

		$this->assertSame(Http::STATUS_NOT_FOUND, $actual->getStatus());
	}

	public function testAttachGroupToSpaceRefusesWhenTheGroupCannotBeChecked(): void {
		// Fail closed: a database error must refuse the attachment, not allow it.
		$this->groupManager->method('get')->with('SPACE-G-Finance-1')
			->willReturn($this->mockGroup('SPACE-G-Finance-1', 'G-Finance-Espace01'));

		$this->groupFoldersGroupsMapper->method('isGroupAppliedToAGroupfolder')
			->willThrowException(new \RuntimeException('relation "oc_group_folders_groups" does not exist'));

		$this->logger->expects($this->once())->method('error');
		$this->spaceManager->expects($this->never())->method('attachGroup');

		try {
			$this->controller->attachGroupToSpace(1, 'SPACE-G-Finance-1');
			$this->fail('A GroupCheckFailedException was expected.');
		} catch (GroupCheckFailedException $e) {
			$this->assertSame('translated: Error attaching the group', $e->getTitle());
			$this->assertStringStartsWith('translated: ', $e->getMessage());
		}
	}

	public function testRemoveUserFromWorkspaceAnswersNotFoundForAnUnknownUser(): void {
		$this->userManager->method('get')->willReturn(null);
		$this->spaceManager->method('get')->willReturn($this->workspace());

		$actual = $this->controller->removeUserFromWorkspace(1, 'nobody');

		$this->assertSame(Http::STATUS_NOT_FOUND, $actual->getStatus());
	}

	/**
	 * @dataProvider groupOutsideTheWorkspaceProvider
	 */
	public function testRemoveUserRefusesAGroupOutsideTheWorkspace(string $gid): void {
		$this->mockSpaceOne();

		$this->userManager->method('get')->willReturn($this->createMock(IUser::class));
		$group = $this->mockGroup($gid);
		$group->expects($this->never())->method('removeUser');
		$this->groupManager->method('get')->willReturn($group);

		$actual = $this->controller->removeUser($this->createMock(IRequest::class), 1, $gid, 'user01');

		$this->assertSame(Http::STATUS_FORBIDDEN, $actual->getStatus());
	}

	public function testRemoveUserInCascadeEmptiesOnlyTheGroupsTheServerKnows(): void {
		$this->spaceManager->method('get')->with(1)->willReturn([
			'id' => 1,
			'groups' => ['SPACE-U-1' => [], 'SPACE-G-HR-1' => []],
		]);

		$request = $this->createMock(IRequest::class);
		$request->method('getParam')->with('cascade', false)->willReturn(true);

		$user = $this->mockUser('user01');
		$groups = $this->mockGroups(['SPACE-U-1', 'SPACE-G-HR-1']);

		$groups['SPACE-U-1']->expects($this->atLeastOnce())->method('removeUser')->with($user);
		$groups['SPACE-G-HR-1']->expects($this->once())->method('removeUser')->with($user);
		$groups['SPACE-GE-1']->expects($this->never())->method('removeUser');

		$this->userService->method('canRemoveWorkspaceManagers')->willReturn(false);

		$actual = $this->controller->removeUser($request, 1, 'SPACE-U-1', 'user01');

		$this->assertContains('SPACE-G-HR-1', $actual->getData()['groups']);
	}

	public function testRemoveUserAnswersNotFoundForAnUnknownGroup(): void {
		$this->userManager->method('get')->willReturn($this->createMock(IUser::class));
		$this->groupManager->method('get')->willReturn(null);

		$actual = $this->controller->removeUser($this->createMock(IRequest::class), 1, 'Nowhere', 'user01');

		$this->assertSame(Http::STATUS_NOT_FOUND, $actual->getStatus());
	}

	/**
	 * @dataProvider undeletableGroupProvider
	 */
	public function testDeleteRefusesAGroupItMustNotDelete(string $gid): void {
		$this->mockSpaceOne();

		$group = $this->mockGroup($gid);
		$group->expects($this->never())->method('delete');
		$this->groupManager->method('get')->willReturn($group);

		$actual = $this->controller->delete($gid, 1);

		$this->assertSame(Http::STATUS_FORBIDDEN, $actual->getStatus());
	}

	public static function undeletableGroupProvider(): array {
		return [
			'a group of another workspace' => ['SPACE-G-HR-11'],
			'the user group of this workspace' => ['SPACE-U-1'],
			'the manager group of this workspace' => ['SPACE-GE-1'],
			'a group added to the workspace' => ['Marketing'],
			'the Nextcloud administrators' => ['admin'],
		];
	}

	public function testDeleteDeletesASubgroupOfTheWorkspace(): void {
		$this->mockSpaceOne();

		$subgroup = $this->mockGroup('SPACE-G-HR-1');
		$subgroup->expects($this->once())->method('delete');
		$this->groupManager->method('get')->with('SPACE-G-HR-1')->willReturn($subgroup);

		$actual = $this->controller->delete(rawurlencode(rawurlencode('SPACE-G-HR-1')), 1);

		$this->assertSame(Http::STATUS_OK, $actual->getStatus());
	}
}
