<?php

declare(strict_types=1);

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

use OCA\Workspace\Db\GroupFoldersGroupsMapper;
use OCA\Workspace\Service\Group\GroupAttachmentPolicy;
use OCP\IGroup;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class GroupAttachmentPolicyTest extends TestCase {

	private MockObject&GroupFoldersGroupsMapper $mapper;
	private GroupAttachmentPolicy $policy;

	public function setUp(): void {
		parent::setUp();

		$this->mapper = $this->createMock(GroupFoldersGroupsMapper::class);
		$this->policy = new GroupAttachmentPolicy($this->mapper);
	}

	private function group(string $gid, ?string $displayName = null): IGroup {
		$group = $this->createMock(IGroup::class);
		$group->method('getGID')->willReturn($gid);
		$group->method('getDisplayName')->willReturn($displayName ?? $gid);

		return $group;
	}

	/**
	 * @dataProvider privilegedGidProvider
	 */
	public function testAPrivilegedGroupCannotBeAttached(string $gid): void {
		$this->mapper->expects($this->never())->method('isGroupAppliedToAGroupfolder');

		$this->assertTrue($this->policy->isPrivileged($gid));
		$this->assertFalse($this->policy->canBeAttached($this->group($gid)));
	}

	public static function privilegedGidProvider(): array {
		return [
			'the Nextcloud administrators' => ['admin'],
			'the General Managers' => ['GeneralManager'],
			'the Workspaces Managers' => ['WorkspacesManagers'],
		];
	}

	public function testAnOrdinaryGroupCanBeAttached(): void {
		$this->mapper->expects($this->never())->method('isGroupAppliedToAGroupfolder');

		$this->assertFalse($this->policy->isPrivileged('Marketing'));
		$this->assertTrue($this->policy->canBeAttached($this->group('Marketing')));
	}

	public function testANewWorkspaceGroupCanBeAttached(): void {
		$this->mapper->method('isGroupAppliedToAGroupfolder')->with('SPACE-G-HR-1')->willReturn(false);

		$this->assertTrue($this->policy->canBeAttached($this->group('SPACE-G-HR-1', 'G-HR-Espace01')));
	}

	public function testAWorkspaceGroupAlreadyAttachedCannotBeAttachedAgain(): void {
		$this->mapper->method('isGroupAppliedToAGroupfolder')->with('SPACE-GE-2')->willReturn(true);

		$this->assertFalse($this->policy->canBeAttached($this->group('SPACE-GE-2', 'WM-Espace02')));
	}

	public function testALegacyGroupRecognisedByItsDisplayNameIsCheckedToo(): void {
		$this->mapper->method('isGroupAppliedToAGroupfolder')->with('Finance-legacy')->willReturn(true);

		$this->assertFalse($this->policy->canBeAttached($this->group('Finance-legacy', 'G-Finance-Espace01')));
	}

	public function testADatabaseErrorIsLeftToTheCaller(): void {
		$this->mapper->method('isGroupAppliedToAGroupfolder')->willThrowException(new \RuntimeException('database down'));

		$this->expectException(\RuntimeException::class);

		$this->policy->canBeAttached($this->group('SPACE-G-HR-1', 'G-HR-Espace01'));
	}
}
