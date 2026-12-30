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

namespace OCA\Workspace\Tests\Unit\Service\Workspace;

use OCA\Workspace\Db\SpaceMapper;
use OCA\Workspace\Service\Share\GroupMembersOnlyChecker;
use OCA\Workspace\Service\Share\ShareMembersOnlyFilter;
use OCA\Workspace\Service\User\UserService;
use OCA\Workspace\Service\Workspace\WorkspaceService;
use OCP\Collaboration\Collaborators\ISearch;
use OCP\IGroupManager;
use OCP\IUser;
use OCP\IUserManager;
use OCP\IUserSession;
use OCP\Share\IManager;
use OCP\Share\IShare;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class WorkspaceServiceSearchUsersTest extends TestCase {

	private MockObject&IUserManager $userManager;
	private MockObject&IUserSession $userSession;
	private MockObject&ISearch $collaboratorSearch;

	/** @var array<string, MockObject&IUser> */
	private array $users = [];

	private WorkspaceService $service;

	public function setUp(): void {
		parent::setUp();

		$this->userManager = $this->createMock(IUserManager::class);
		$this->userSession = $this->createMock(IUserSession::class);
		$this->collaboratorSearch = $this->createMock(ISearch::class);

		foreach (['alice' => 'Alice', 'bob' => 'Bob', 'manager' => 'Marie Manager'] as $uid => $displayName) {
			$user = $this->createMock(IUser::class);
			$user->method('getUID')->willReturn($uid);
			$user->method('getDisplayName')->willReturn($displayName);
			$this->users[$uid] = $user;
		}

		$this->userManager
			->method('get')
			->willReturnCallback(fn (string $uid) => $this->users[$uid] ?? null);

		$this->userSession
			->method('getUser')
			->willReturn($this->users['manager']);

		$this->service = new WorkspaceService(
			$this->createMock(IGroupManager::class),
			$this->createMock(IManager::class),
			$this->userManager,
			$this->userSession,
			$this->createMock(LoggerInterface::class),
			$this->createMock(SpaceMapper::class),
			$this->createMock(UserService::class),
			$this->createMock(ShareMembersOnlyFilter::class),
			$this->createMock(GroupMembersOnlyChecker::class),
			$this->collaboratorSearch,
		);
	}

	private function match(string $uid): array {
		return [
			'label' => $this->users[$uid]->getDisplayName(),
			'value' => [
				'shareType' => IShare::TYPE_USER,
				'shareWith' => $uid,
			],
		];
	}

	private function uids(array $users): array {
		return array_map(fn (IUser $user) => $user->getUID(), $users);
	}

	public function testSearchesByNameThroughTheSharingSearch(): void {
		$this->collaboratorSearch
			->expects($this->once())
			->method('search')
			->with('ali', [IShare::TYPE_USER], false, 50, 0)
			->willReturn([
				[
					'users' => [$this->match('alice')],
					'exact' => ['users' => []],
				],
				false,
			]);

		$this->userManager
			->expects($this->never())
			->method('searchDisplayName');

		$this->assertSame(['alice'], $this->uids($this->service->searchUsers('ali')));
	}

	public function testOnlyReturnsTheUsersTheSharingSearchFinds(): void {
		// With the enumeration restricted, the sharing search returns no wide match.
		$this->collaboratorSearch
			->method('search')
			->willReturn([
				[
					'users' => [],
					'exact' => ['users' => [$this->match('bob')]],
				],
				false,
			]);

		$this->assertSame(['bob'], $this->uids($this->service->searchUsers('bob')));
	}

	public function testListsWithAnEmptySearchForTheWildcard(): void {
		$this->collaboratorSearch
			->expects($this->once())
			->method('search')
			->with('', [IShare::TYPE_USER], false, 50, 0)
			->willReturn([
				[
					'users' => [$this->match('alice'), $this->match('bob')],
					'exact' => ['users' => []],
				],
				false,
			]);

		$this->assertSame(['alice', 'bob', 'manager'], $this->uids($this->service->searchUsers('*')));
	}

	public function testAddsTheCurrentUserWhenTheyMatch(): void {
		$this->collaboratorSearch
			->method('search')
			->willReturn([
				[
					'users' => [],
					'exact' => ['users' => []],
				],
				false,
			]);

		$this->assertSame(['manager'], $this->uids($this->service->searchUsers('marie')));
	}

	public function testDoesNotAddTheCurrentUserWhenTheyDoNotMatch(): void {
		$this->collaboratorSearch
			->method('search')
			->willReturn([
				[
					'users' => [$this->match('alice')],
					'exact' => ['users' => []],
				],
				false,
			]);

		$this->assertSame(['alice'], $this->uids($this->service->searchUsers('ali')));
	}

	public function testSkipsUsersThatNoLongerExist(): void {
		$this->collaboratorSearch
			->method('search')
			->willReturn([
				[
					'users' => [
						[
							'label' => 'Gone',
							'value' => ['shareType' => IShare::TYPE_USER, 'shareWith' => 'gone'],
						],
						$this->match('alice'),
					],
					'exact' => ['users' => []],
				],
				false,
			]);

		$this->assertSame(['alice'], $this->uids($this->service->searchUsers('li')));
	}
}
