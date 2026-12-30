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
use OCA\Workspace\Exception\GroupException;
use OCA\Workspace\Service\Group\AdminUserGroup;
use OCA\Workspace\Service\Group\WorkspaceGroupPolicy;
use OCA\Workspace\Service\Share\GroupMembersOnlyChecker;
use OCA\Workspace\Service\Share\ShareMembersOnlyFilter;
use OCA\Workspace\Service\User\UserService;
use OCA\Workspace\Service\Workspace\SpaceManager;
use OCP\AppFramework\Http;
use OCP\Collaboration\Collaborators\ISearch;
use OCP\IGroup;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserManager;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class GroupControllerTest extends TestCase {

	private MockObject&IGroupManager $groupManager;
	private MockObject&SpaceManager $spaceManager;
	private MockObject&IUserManager $userManager;
	private MockObject&ISearch $collaboratorSearch;
	private MockObject&LoggerInterface $logger;
	private MockObject&UserService $userService;
	private MockObject&GroupMembersOnlyChecker $groupMembersOnlyChecker;
	private MockObject&ShareMembersOnlyFilter $shareMembersOnlyFilter;
	private MockObject&AdminUserGroup $adminUserGroup;

	private GroupController $controller;

	public function setUp(): void {
		parent::setUp();

		$this->groupManager = $this->createMock(IGroupManager::class);
		$this->spaceManager = $this->createMock(SpaceManager::class);
		$this->userManager = $this->createMock(IUserManager::class);
		$this->collaboratorSearch = $this->createMock(ISearch::class);
		$this->logger = $this->createMock(LoggerInterface::class);
		$this->userService = $this->createMock(UserService::class);
		$this->groupMembersOnlyChecker = $this->createMock(GroupMembersOnlyChecker::class);
		$this->shareMembersOnlyFilter = $this->createMock(ShareMembersOnlyFilter::class);
		$this->adminUserGroup = $this->createMock(AdminUserGroup::class);

		$this->controller = new GroupController(
			$this->groupManager,
			$this->spaceManager,
			$this->userManager,
			$this->collaboratorSearch,
			$this->logger,
			$this->userService,
			$this->groupMembersOnlyChecker,
			$this->shareMembersOnlyFilter,
			$this->adminUserGroup,
			// The real policy too: which groups may be acted on is what is tested.
			new WorkspaceGroupPolicy($this->spaceManager),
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
	 * The groups listed in $otherGids exist too.
	 *
	 * @return array<string, IGroup&MockObject>
	 */
	private function mockGroups(array $userGids, array $missingGids = [], array $otherGids = []): array {
		$groups = [];
		$gids = [...array_keys($this->workspace()['groups']), 'WorkspacesManagers', ...$otherGids];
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
	private function mockSpaceOne(array $extraGroups = []): void {
		$this->spaceManager
			->method('get')
			->with(1)
			->willReturn([
				'id' => 1,
				'name' => 'Espace01',
				'groupfolderId' => 10,
				'groups' => [
					'SPACE-GE-1' => ['gid' => 'SPACE-GE-1', 'displayName' => 'WM-Espace01'],
					'SPACE-U-1' => ['gid' => 'SPACE-U-1', 'displayName' => 'U-Espace01'],
					'SPACE-G-HR-1' => ['gid' => 'SPACE-G-HR-1', 'displayName' => 'G-HR-Espace01'],
				] + $extraGroups,
				'added_groups' => (object)['Marketing' => ['gid' => 'Marketing', 'displayName' => 'Marketing']],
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
		// Leaves a trace of the attempt.
		$this->logger->expects($this->once())->method('warning')->with($this->stringContains($gid));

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
		// Leaves a trace of the attempt.
		$this->logger->expects($this->once())->method('warning')->with($this->stringContains($gid));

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

	/**
	 * @dataProvider outsideGidProvider
	 */
	public function testAddUserRefusesAnOutsideGroupEvenListedInTheWorkspace(string $gid): void {
		// Being listed among the workspace's groups is not enough: the gid must
		// be the one of the workspace's user group, manager group or a subgroup.
		$this->spaceManager
			->method('get')
			->with(1)
			->willReturn(['id' => 1, 'name' => 'Espace01', 'groups' => [$gid => ['gid' => $gid, 'displayName' => 'G-' . $gid]], 'added_groups' => (object)[]])
		;

		$actual = $this->controller->addUser('1', $gid, 'user01');

		$this->assertSame(Http::STATUS_FORBIDDEN, $actual->getStatus());
	}

	public static function outsideGidProvider(): array {
		return [
			'the Nextcloud administrators' => ['admin'],
			'any other group' => ['SubAdmins'],
		];
	}

	public function testAddUserAnswersNotFoundForAnUnknownUser(): void {
		$this->mockSpaceOne();

		$subgroup = $this->mockGroup('SPACE-G-HR-1');
		$subgroup->expects($this->never())->method('addUser');
		$this->groupManager->method('get')->willReturn($subgroup);
		$this->userManager->method('get')->with('nobody')->willReturn(null);

		$actual = $this->controller->addUser('1', 'SPACE-G-HR-1', 'nobody');

		$this->assertSame(Http::STATUS_NOT_FOUND, $actual->getStatus());
	}

	public function testAddUserAddsTheUserToAGroupOfTheWorkspace(): void {
		$this->logger->expects($this->never())->method('warning');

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

		$this->groupManager->method('get')->with('SPACE-G-HR-1')->willReturn($subgroup);

		$subgroup->expects($this->once())->method('setDisplayName')->with('G-Finance-Espace01');

		$actual = $this->controller->rename('G-Finance-Espace01', 'SPACE-G-HR-1', 1);

		$this->assertSame(Http::STATUS_OK, $actual->getStatus());
	}

	public function testCreateCreatesASubgroupAttachedToTheWorkspace(): void {
		$this->mockSpaceOne();
		$group = $this->mockGroup('SPACE-G-Finance-1', 'G-Finance-Espace01');
		$group->method('getBackendNames')->willReturn(['Database']);

		// The surrounding blanks are not part of the name.
		$this->spaceManager
			->expects($this->once())
			->method('createSubgroup')
			->with(1, 'Finance')
			->willReturn($group)
		;

		$actual = $this->controller->create(1, ' Finance ');

		$this->assertSame(Http::STATUS_OK, $actual->getStatus());
		$this->assertSame('SPACE-G-Finance-1', $actual->getData()['group']['gid']);
		$this->assertSame('G-Finance-Espace01', $actual->getData()['group']['displayName']);
	}

	/**
	 * @dataProvider emptyNameProvider
	 */
	public function testCreateRefusesAnEmptyName(string $name): void {
		$this->spaceManager->expects($this->never())->method('createSubgroup');

		$actual = $this->controller->create(1, $name);

		$this->assertSame(Http::STATUS_BAD_REQUEST, $actual->getStatus());
	}

	public static function emptyNameProvider(): array {
		return [
			'an empty name' => [''],
			'only blanks' => ['   '],
		];
	}

	public function testCreateAnswersConflictWhenTheGroupAlreadyExists(): void {
		$this->mockSpaceOne();
		$this->spaceManager
			->method('createSubgroup')
			->willThrowException(new GroupException('Group with display name G-Finance-Espace01 already exists.', Http::STATUS_CONFLICT))
		;

		$actual = $this->controller->create(1, 'Finance');

		$this->assertSame(Http::STATUS_CONFLICT, $actual->getStatus());
	}

	public function testCreateRefusesTheNameOfAnotherGroupOfTheWorkspace(): void {
		// G-hr-Espace01 is G-HR-Espace01, the name of SPACE-G-HR-1, in another case.
		$this->mockSpaceOne();

		$this->spaceManager->expects($this->never())->method('createSubgroup');

		$actual = $this->controller->create(1, 'hr');

		$this->assertSame(Http::STATUS_CONFLICT, $actual->getStatus());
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
		// Leaves a trace of the attempt.
		$this->logger->expects($this->once())->method('warning')->with($this->stringContains($gid));

		$this->mockSpaceOne();

		// Neither looked up: the answer must not tell whether the group exists.
		$this->userManager->expects($this->never())->method('get');
		$this->groupManager->expects($this->never())->method('get');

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

	/**
	 * Workspace 1 with an added group whose display name starts with G-,
	 * which classifies it among the workspace's groups.
	 */
	private function workspaceWithAnAddedGroupNamedLikeASubgroup(): array {
		$space = $this->workspace();
		$space['groups']['Compta'] = ['gid' => 'Compta', 'displayName' => 'G-Compta'];

		return $space;
	}

	public function testRemoveUserFromWorkspaceLeavesTheAddedGroupsAlone(): void {
		$this->spaceManager->method('get')->with(1)->willReturn($this->workspaceWithAnAddedGroupNamedLikeASubgroup());
		$user = $this->mockUser('user01');
		$groups = $this->mockGroups(['SPACE-U-1', 'Compta'], [], ['Compta']);

		$groups['SPACE-U-1']->expects($this->once())->method('removeUser')->with($user);
		$groups['Compta']->expects($this->never())->method('removeUser');

		$this->userService->method('canRemoveWorkspaceManagers')->willReturn(false);

		$actual = $this->controller->removeUserFromWorkspace(1, 'user01');

		$this->assertNotContains('Compta', $actual->getData()['groups']);
	}

	public function testRemoveUserInCascadeLeavesTheAddedGroupsAlone(): void {
		$this->spaceManager->method('get')->with(1)->willReturn($this->workspaceWithAnAddedGroupNamedLikeASubgroup());

		$request = $this->createMock(IRequest::class);
		$request->method('getParam')->with('cascade', false)->willReturn(true);

		$user = $this->mockUser('user01');
		$groups = $this->mockGroups(['SPACE-U-1', 'Compta'], [], ['Compta']);

		$groups['Compta']->expects($this->never())->method('removeUser');

		$this->userService->method('canRemoveWorkspaceManagers')->willReturn(false);

		$actual = $this->controller->removeUser($request, 1, 'SPACE-U-1', 'user01');

		$this->assertNotContains('Compta', $actual->getData()['groups']);
	}

	public function testRemoveUserAnswersNotFoundForAGroupOfTheWorkspaceThatNoLongerExists(): void {
		// Still attached to the groupfolder, but deleted from Nextcloud.
		$this->mockSpaceOne();
		$this->userManager->method('get')->willReturn($this->createMock(IUser::class));
		$this->groupManager->method('get')->willReturn(null);

		$actual = $this->controller->removeUser($this->createMock(IRequest::class), 1, 'SPACE-G-HR-1', 'user01');

		$this->assertSame(Http::STATUS_NOT_FOUND, $actual->getStatus());
	}

	public function testRemoveUserRefusesAnUnknownGroup(): void {
		$this->mockSpaceOne();

		$actual = $this->controller->removeUser($this->createMock(IRequest::class), 1, 'Nowhere', 'user01');

		$this->assertSame(Http::STATUS_FORBIDDEN, $actual->getStatus());
	}

	/**
	 * @dataProvider undeletableGroupProvider
	 */
	public function testDeleteRefusesAGroupItMustNotDelete(string $gid): void {
		// Leaves a trace of the attempt.
		$this->logger->expects($this->once())->method('warning')->with($this->stringContains($gid));

		$this->mockSpaceOne();

		$group = $this->mockGroup($gid);
		$group->expects($this->never())->method('delete');
		$this->groupManager->method('get')->willReturn($group);

		$actual = $this->controller->delete($gid, 1);

		$this->assertSame(Http::STATUS_FORBIDDEN, $actual->getStatus());
	}

	/**
	 * @dataProvider undeletableGroupProvider
	 */
	public function testRenameRefusesAGroupItMustNotRename(string $gid): void {
		// Leaves a trace of the attempt.
		$this->logger->expects($this->once())->method('warning')->with($this->stringContains($gid));

		$this->mockSpaceOne();

		$group = $this->mockGroup($gid);
		$group->expects($this->never())->method('setDisplayName');
		$this->groupManager->method('get')->willReturn($group);

		$actual = $this->controller->rename('G-Finance-Espace01', $gid, 1);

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

	private function mockSpaceWithTwoSubgroups(): IGroup&MockObject {
		$this->spaceManager
			->method('get')
			->with(1)
			->willReturn([
				'id' => 1,
				'name' => 'Espace01',
				'groups' => [
					'SPACE-GE-1' => ['gid' => 'SPACE-GE-1', 'displayName' => 'WM-Espace01'],
					'SPACE-U-1' => ['gid' => 'SPACE-U-1', 'displayName' => 'U-Espace01'],
					'SPACE-G-HR-1' => ['gid' => 'SPACE-G-HR-1', 'displayName' => 'G-HR-Espace01'],
					'SPACE-G-Finance-1' => ['gid' => 'SPACE-G-Finance-1', 'displayName' => 'G-Finance-Espace01'],
				],
				'added_groups' => (object)[],
			])
		;

		$subgroup = $this->mockGroup('SPACE-G-HR-1', 'G-HR-Espace01');
		$subgroup->method('getBackendNames')->willReturn(['Database']);
		$this->groupManager->method('get')->with('SPACE-G-HR-1')->willReturn($subgroup);

		return $subgroup;
	}

	/**
	 * @dataProvider nameWithoutSubgroupPrefixProvider
	 */
	public function testRenameRefusesANameWithoutTheSubgroupPrefix(string $newGroupName): void {
		$subgroup = $this->mockSpaceWithTwoSubgroups();
		$subgroup->expects($this->never())->method('setDisplayName');

		$actual = $this->controller->rename($newGroupName, 'SPACE-G-HR-1', 1);

		$this->assertSame(Http::STATUS_BAD_REQUEST, $actual->getStatus());
	}

	public static function nameWithoutSubgroupPrefixProvider(): array {
		return [
			'the user group of this workspace' => ['U-Espace01'],
			'the manager group of another workspace' => ['WM-Espace02'],
			'a manager group from before 3.0' => ['GE-Espace01'],
			'any group' => ['admin'],
			'the prefix in another case' => ['g-HR-Espace01'],
		];
	}

	public function testRenameRefusesTheNameOfAnotherSubgroupOfTheWorkspace(): void {
		$subgroup = $this->mockSpaceWithTwoSubgroups();
		$subgroup->expects($this->never())->method('setDisplayName');

		$actual = $this->controller->rename('G-FINANCE-Espace01', 'SPACE-G-HR-1', 1);

		$this->assertSame(Http::STATUS_CONFLICT, $actual->getStatus());
	}

	public function testRenameAcceptsTheSubgroupsOwnNameInAnotherCase(): void {
		$subgroup = $this->mockSpaceWithTwoSubgroups();
		$subgroup->expects($this->once())->method('setDisplayName')->with('G-hr-Espace01');

		$actual = $this->controller->rename('G-hr-Espace01', 'SPACE-G-HR-1', 1);

		$this->assertSame(Http::STATUS_OK, $actual->getStatus());
	}

	/**
	 * The collaborator search finds $gids, the group manager resolves those
	 * listed in $groups and returns null for the others.
	 *
	 * @param array<string, IGroup&MockObject> $groups
	 */
	private function mockSearch(array $gids, array $groups): void {
		$this->collaboratorSearch
			->expects($this->once())
			->method('search')
			->willReturn([
				[
					'groups' => array_map(fn (string $gid) => ['value' => ['shareWith' => $gid]], $gids),
					'exact' => ['groups' => []],
				],
				false,
			])
		;

		$this->groupManager
			->expects($this->any())
			->method('get')
			->willReturnCallback(fn (string $gid) => $groups[$gid] ?? null)
		;
	}

	/**
	 * A searched group must never load its members, which is slow on large LDAP groups.
	 */
	private function mockSearchedGroup(string $gid): IGroup&MockObject {
		$group = $this->createMock(IGroup::class);
		$group->method('getGID')->willReturn($gid);
		$group->method('getDisplayName')->willReturn($gid);
		$group->method('getBackendNames')->willReturn(['LDAP']);
		$group->expects($this->never())->method('count');
		$group->expects($this->never())->method('getUsers');

		return $group;
	}

	public function testSearchDoesNotCountGroupMembers(): void {
		$this->mockSearch(['Robots 1', 'Robots 0'], [
			'Robots 1' => $this->mockSearchedGroup('Robots 1'),
			'Robots 0' => $this->mockSearchedGroup('Robots 0'),
		]);

		$actual = $this->controller->search('Robot', true)->getData();

		$this->assertSame(['Robots 0', 'Robots 1'], array_keys($actual));
		$this->assertArrayNotHasKey('usersCount', $actual['Robots 0']);
	}

	public function testSearchSkipsGroupsThatNoLongerExist(): void {
		$this->mockSearch(['deleted', 'marketing'], [
			'marketing' => $this->mockSearchedGroup('marketing'),
		]);

		$actual = $this->controller->search('e', true)->getData();

		$this->assertSame(['marketing'], array_keys($actual));
	}

	// The front end encodes a gid twice so that a "/" gets past Apache: the controller receives it
	// encoded once
	public function testAddUserDecodesAGidWithASlash(): void {
		$this->mockSpaceOne(['SPACE-G-R&D/Ops-1' => ['gid' => 'SPACE-G-R&D/Ops-1', 'displayName' => 'G-R&D/Ops-Espace01']]);

		$user = $this->mockUser('user01');
		$subgroup = $this->mockGroup('SPACE-G-R&D/Ops-1');
		$userGroup = $this->mockGroup('SPACE-U-1');

		$this->groupManager
			->method('get')
			->willReturnMap([
				['SPACE-G-R&D/Ops-1', $subgroup],
				['SPACE-U-1', $userGroup],
			])
		;

		$subgroup->expects($this->once())->method('addUser')->with($user);

		$actual = $this->controller->addUser('1', 'SPACE-G-R%26D%2FOps-1', 'user01');

		$this->assertSame(Http::STATUS_CREATED, $actual->getStatus());
	}

	public function testDeleteKeepsThePlusSignsOfAGid(): void {
		$this->mockSpaceOne(['SPACE-G-C++-1' => ['gid' => 'SPACE-G-C++-1', 'displayName' => 'G-C++-Espace01']]);

		$subgroup = $this->mockGroup('SPACE-G-C++-1');
		$subgroup->expects($this->once())->method('delete');
		$this->groupManager->method('get')->with('SPACE-G-C++-1')->willReturn($subgroup);

		$actual = $this->controller->delete('SPACE-G-C%2B%2B-1', 1);

		$this->assertSame(Http::STATUS_OK, $actual->getStatus());
	}
}
