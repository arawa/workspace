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

namespace OCA\Workspace\Tests\Unit\Formatter\Group;

use OCA\Workspace\Formatter\Group\GroupFormatter;
use OCP\IGroup;
use OCP\IUser;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class GroupFormatterTest extends TestCase {
	private function group(string $gid, string $displayName): MockObject&IGroup {
		$group = $this->createMock(IGroup::class);
		$group->method('getGID')->willReturn($gid);
		$group->method('getDisplayName')->willReturn($displayName);
		$group->method('getBackendNames')->willReturn(['LDAP']);

		return $group;
	}

	private function user(string $uid): IUser {
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn($uid);

		return $user;
	}

	public function testFormatGroupsWithoutUsersCountNeverLoadsMembers(): void {
		$group = $this->group('Robots 0', 'Robots 0');
		$group->expects($this->never())->method('count');
		$group->expects($this->never())->method('getUsers');

		$this->assertSame(
			[
				'Robots 0' => [
					'gid' => 'Robots 0',
					'displayName' => 'Robots 0',
					'types' => ['LDAP'],
					'slug' => 'Robots%25200',
				],
			],
			GroupFormatter::formatGroupsWithoutUsersCount([$group])
		);
	}

	public function testFormatNewGroupHasNoUsersWithoutCounting(): void {
		$group = $this->group('marketing', 'Marketing');
		$group->expects($this->never())->method('count');
		$group->expects($this->never())->method('getUsers');

		$this->assertSame(
			[
				'gid' => 'marketing',
				'displayName' => 'Marketing',
				'types' => ['LDAP'],
				'slug' => 'marketing',
				'usersCount' => 0,
			],
			GroupFormatter::formatNewGroup($group)
		);
	}

	public function testFormatGroupsCountsAddedGroupsWithoutLoadingMembers(): void {
		$group = $this->group('formatter-test-group', 'Formatter test');
		$group->expects($this->never())->method('count');
		$group->expects($this->never())->method('getUsers');

		$group->method('searchUsers')->willReturn([
			$this->user('formatter-test-1'),
			$this->user('formatter-test-2'),
		]);

		$actual = GroupFormatter::formatGroups([$group]);

		$this->assertSame(2, $actual['formatter-test-group']['usersCount']);
	}

	public function testFormatGroupsUsesBackendCountForWorkspaceGroups(): void {
		$group = $this->group('SPACE-U-1', 'U-Espace01');
		$group->method('count')->willReturn(5);
		$group->expects($this->never())->method('getUsers');

		$actual = GroupFormatter::formatGroups([$group]);

		$this->assertSame(5, $actual['SPACE-U-1']['usersCount']);
	}

	public function testFormatGroupsCastsUncountableWorkspaceGroupToZero(): void {
		$group = $this->group('SPACE-U-1', 'U-Espace01');
		$group->method('count')->willReturn(false);

		$actual = GroupFormatter::formatGroups([$group]);

		$this->assertSame(0, $actual['SPACE-U-1']['usersCount']);
	}
}
