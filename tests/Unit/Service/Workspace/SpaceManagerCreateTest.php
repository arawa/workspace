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

use OCA\Workspace\Db\Space;
use OCA\Workspace\Db\SpaceMapper;
use OCA\Workspace\Exception\CreateGroupException;
use OCA\Workspace\Helper\GroupfolderHelper;
use OCA\Workspace\Service\Group\UserGroup;
use OCA\Workspace\Service\Group\WorkspaceManagerGroup;
use OCA\Workspace\Service\Workspace\SpaceManager;
use OCP\AppFramework\Http;
use OCP\IGroup;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * When a group of the new workspace cannot be created, nothing of the
 * workspace may be left behind.
 */
class SpaceManagerCreateTest extends TestCase {

	private const FOLDER_ID = 9;
	private const SPACE_ID = 4;

	private MockObject&GroupfolderHelper $folderHelper;
	private MockObject&SpaceMapper $spaceMapper;
	private MockObject&WorkspaceManagerGroup $workspaceManagerGroup;
	private MockObject&UserGroup $userGroup;

	private SpaceManager $spaceManager;

	public function setUp(): void {
		parent::setUp();

		$this->folderHelper = $this->createMock(GroupfolderHelper::class);
		$this->spaceMapper = $this->createMock(SpaceMapper::class);
		$this->workspaceManagerGroup = $this->createMock(WorkspaceManagerGroup::class);
		$this->userGroup = $this->createMock(UserGroup::class);

		// Built from the constructor's signature, so that this test does not
		// depend on the manager's other dependencies.
		$arguments = array_map(
			fn (\ReflectionParameter $parameter) => match ($parameter->getName()) {
				'folderHelper' => $this->folderHelper,
				'spaceMapper' => $this->spaceMapper,
				'workspaceManagerGroup' => $this->workspaceManagerGroup,
				'userGroup' => $this->userGroup,
				default => $this->createMock($parameter->getType()->getName()),
			},
			(new \ReflectionMethod(SpaceManager::class, '__construct'))->getParameters()
		);

		$this->spaceManager = new SpaceManager(...$arguments);

		$this->folderHelper
			->method('createFolder')
			->willReturn(self::FOLDER_ID);

		$this->spaceMapper
			->method('insert')
			->willReturnCallback(function (Space $space): Space {
				$space->setId(self::SPACE_ID);
				return $space;
			});
	}

	private function groupAlreadyExists(string $gid): CreateGroupException {
		return new CreateGroupException("The group {$gid} already exists.", Http::STATUS_CONFLICT);
	}

	private function expectTheWorkspaceToBeUndone(): void {
		$this->spaceMapper
			->expects($this->once())
			->method('deleteSpace')
			->with(self::SPACE_ID);

		$this->folderHelper
			->expects($this->once())
			->method('removeFolder')
			->with(self::FOLDER_ID);

		$this->folderHelper
			->expects($this->never())
			->method('addApplicableGroup');
	}

	public function testUndoesTheWorkspaceWhenItsManagerGroupAlreadyExists(): void {
		$this->workspaceManagerGroup
			->method('create')
			->willThrowException($this->groupAlreadyExists('SPACE-GE-4'));

		$this->userGroup
			->expects($this->never())
			->method('create');

		$this->expectTheWorkspaceToBeUndone();
		$this->expectException(CreateGroupException::class);

		$this->spaceManager->create('Espace04');
	}

	public function testUndoesTheWorkspaceAndItsManagerGroupWhenItsUserGroupAlreadyExists(): void {
		$managerGroup = $this->createMock(IGroup::class);
		$managerGroup
			->expects($this->once())
			->method('delete');

		$this->workspaceManagerGroup
			->method('create')
			->willReturn($managerGroup);

		$this->userGroup
			->method('create')
			->willThrowException($this->groupAlreadyExists('SPACE-U-4'));

		$this->expectTheWorkspaceToBeUndone();
		$this->expectException(CreateGroupException::class);

		$this->spaceManager->create('Espace04');
	}
}
