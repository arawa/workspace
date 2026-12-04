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

namespace OCA\Workspace\Tests\Unit\Service\Group;

use OCA\Workspace\Service\Group\ConnectableGroupChecker;
use OCP\Collaboration\Collaborators\ISearch;
use OCP\IGroup;
use OCP\Share\IShare;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ConnectableGroupCheckerTest extends TestCase {

	private MockObject&ISearch $collaboratorSearch;

	private ConnectableGroupChecker $checker;

	public function setUp(): void {
		parent::setUp();

		$this->collaboratorSearch = $this->createMock(ISearch::class);
		$this->checker = new ConnectableGroupChecker($this->collaboratorSearch);
	}

	private function group(string $gid, ?string $displayName = null): MockObject&IGroup {
		$group = $this->createMock(IGroup::class);
		$group->method('getGID')->willReturn($gid);
		$group->method('getDisplayName')->willReturn($displayName ?? $gid);

		return $group;
	}

	private function sharingSearchFinds(array $exactGids, array $wideGids = []): void {
		$match = fn (string $gid) => [
			'label' => $gid,
			'value' => [
				'shareType' => IShare::TYPE_GROUP,
				'shareWith' => $gid,
			],
		];

		$this->collaboratorSearch
			->method('search')
			->willReturn([
				[
					'groups' => array_map($match, $wideGids),
					'exact' => ['groups' => array_map($match, $exactGids)],
				],
				false,
			]);
	}

	public function testAcceptsAGroupTheUserCanShareWith(): void {
		$this->collaboratorSearch
			->expects($this->once())
			->method('search')
			->with('Marketing', [IShare::TYPE_GROUP], false, $this->greaterThan(0), 0)
			->willReturn([
				[
					'groups' => [],
					'exact' => ['groups' => [[
						'label' => 'Marketing',
						'value' => ['shareType' => IShare::TYPE_GROUP, 'shareWith' => 'Marketing'],
					]]],
				],
				false,
			]);

		$this->assertTrue($this->checker->canBeConnected($this->group('Marketing')));
	}

	public function testRefusesAGroupTheUserCannotShareWith(): void {
		$this->sharingSearchFinds([]);

		$this->assertFalse($this->checker->canBeConnected($this->group('admin')));
	}

	public function testRefusesAGroupOnlyFoundAsAWideMatch(): void {
		// Only an exact match tells that the user may share with this very group.
		$this->sharingSearchFinds([], ['Marketing', 'Marketing-team']);

		$this->assertFalse($this->checker->canBeConnected($this->group('Marketing')));
	}

	public function testRefusesAnotherGroupFoundAsExactMatch(): void {
		// A group whose display name equals the gid of the requested one.
		$this->sharingSearchFinds(['other-gid']);

		$this->assertFalse($this->checker->canBeConnected($this->group('Marketing')));
	}

	/**
	 * @return array<string, array{string, ?string}>
	 */
	public static function refusedGroupProvider(): array {
		return [
			'workspace user group' => ['SPACE-U-3', 'U-Espace03'],
			'workspace manager group' => ['SPACE-GE-3', 'WM-Espace03'],
			'workspace subgroup' => ['SPACE-G-3-team', 'team'],
			'legacy workspace subgroup' => ['team', 'G-team'],
			'General Managers' => ['GeneralManager', null],
			'Workspace Managers' => ['WorkspacesManagers', null],
		];
	}

	/**
	 * @dataProvider refusedGroupProvider
	 */
	public function testRefusesTheGroupsOfTheApp(string $gid, ?string $displayName): void {
		$this->sharingSearchFinds([$gid]);

		$this->assertFalse($this->checker->canBeConnected($this->group($gid, $displayName)));
	}
}
