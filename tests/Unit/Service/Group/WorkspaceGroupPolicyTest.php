<?php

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

namespace OCA\Workspace\Tests\Unit\Service\Group;

use OCA\Workspace\Service\Group\WorkspaceGroupPolicy;
use OCA\Workspace\Service\Workspace\SpaceManager;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class WorkspaceGroupPolicyTest extends TestCase {
	private MockObject&SpaceManager $spaceManager;

	private WorkspaceGroupPolicy $policy;

	public function setUp(): void {
		parent::setUp();

		$this->spaceManager = $this->createMock(SpaceManager::class);

		$this->policy = new WorkspaceGroupPolicy($this->spaceManager);
	}

	/**
	 * The groups attached to the groupfolder of workspace 1 and classified
	 * as workspace groups, as SpaceManager::get() returns them.
	 */
	private function mockSpaceOne(): void {
		$groups = [
			'SPACE-GE-1' => 'WM-Espace01',
			'SPACE-U-1' => 'U-Espace01',
			'SPACE-G-HR-1' => 'G-HR-Espace01',
			// A subgroup created before 3.0.
			'Finance-1' => 'G-Finance-Espace01',
			// A Nextcloud group attached to the workspace whose name starts
			// with G-, and that is classified as a workspace group because of it.
			'Compta' => 'G-Compta',
			// Inconsistent data: a group neither SPACE- nor named G-, groups of
			// another workspace, or a privileged one.
			'Sales-1' => 'Sales',
			'SPACE-G-HR-2' => 'G-HR-Espace02',
			'SPACE-U-2' => 'U-Espace02',
			'admin' => 'admin',
		];

		$formatted = [];
		foreach ($groups as $gid => $displayName) {
			$formatted[$gid] = ['gid' => $gid, 'displayName' => $displayName];
		}

		$this->spaceManager
			->method('get')
			->willReturnCallback(fn (int $spaceId) => $spaceId !== 1 ? null : [
				'id' => 1,
				'name' => 'Espace01',
				'groups' => $formatted,
			])
		;
	}

	/**
	 * @dataProvider groupProvider
	 */
	public function testIsOwnGroup(string $gid, bool $isOwnGroup, bool $isSubgroup): void {
		$this->mockSpaceOne();

		$this->assertSame($isOwnGroup, $this->policy->isOwnGroup(1, $gid));
	}

	/**
	 * @dataProvider groupProvider
	 */
	public function testIsSubgroup(string $gid, bool $isOwnGroup, bool $isSubgroup): void {
		$this->mockSpaceOne();

		$this->assertSame($isSubgroup, $this->policy->isSubgroup(1, $gid));
	}

	public static function groupProvider(): array {
		return [
			'its manager group' => ['SPACE-GE-1', true, false],
			'its user group' => ['SPACE-U-1', true, false],
			'a subgroup' => ['SPACE-G-HR-1', true, true],
			'a subgroup created before 3.0' => ['Finance-1', true, true],
			'an added group named G-' => ['Compta', false, false],
			'a group without the subgroup gid nor the G- name' => ['Sales-1', false, false],
			'a subgroup of another workspace' => ['SPACE-G-HR-2', false, false],
			'the user group of another workspace' => ['SPACE-U-2', false, false],
			'the Nextcloud administrators' => ['admin', false, false],
			'a group not attached to the workspace' => ['SPACE-G-Sales-1', false, false],
		];
	}

	public function testNoGroupBelongsToAWorkspaceThatDoesNotExist(): void {
		$this->mockSpaceOne();

		$this->assertFalse($this->policy->isOwnGroup(3, 'SPACE-U-3'));
	}

	public function testOwnGroupIdsLeavesTheOtherGroupsOut(): void {
		$this->mockSpaceOne();

		$this->assertSame(
			['SPACE-GE-1', 'SPACE-U-1', 'SPACE-G-HR-1', 'Finance-1'],
			$this->policy->ownGroupIds(1)
		);
	}

	public function testAWorkspaceThatDoesNotExistHasNoOwnGroup(): void {
		$this->mockSpaceOne();

		$this->assertSame([], $this->policy->ownGroupIds(3));
	}

	/**
	 * @dataProvider nameProvider
	 */
	public function testIsNameTaken(string $displayName, ?string $exceptGid, bool $expected): void {
		$this->mockSpaceOne();

		$this->assertSame($expected, $this->policy->isNameTaken(1, $displayName, $exceptGid));
	}

	public static function nameProvider(): array {
		return [
			'the name of a subgroup' => ['G-HR-Espace01', null, true],
			'whatever the case' => ['g-hr-espace01', null, true],
			'the name of the user group' => ['U-Espace01', null, true],
			'a name nobody has' => ['G-Legal-Espace01', null, false],
			'its own name' => ['G-HR-Espace01', 'SPACE-G-HR-1', false],
			'the name of another group than its own' => ['G-Finance-Espace01', 'SPACE-G-HR-1', true],
		];
	}

	public function testNoNameIsTakenInAWorkspaceThatDoesNotExist(): void {
		$this->mockSpaceOne();

		$this->assertFalse($this->policy->isNameTaken(3, 'G-HR-Espace01'));
	}
}
