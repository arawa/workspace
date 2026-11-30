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

use OCA\Workspace\Controller\ConnectedGroupController;
use OCA\Workspace\Db\Space;
use OCA\Workspace\Db\SpaceMapper;
use OCA\Workspace\Folder\RootFolder;
use OCA\Workspace\Group\Admin\AdminGroup;
use OCA\Workspace\Group\Admin\AdminUserGroup;
use OCA\Workspace\Helper\GroupfolderHelper;
use OCA\Workspace\Service\Group\ConnectableGroupChecker;
use OCA\Workspace\Service\Group\UserGroup;
use OCA\Workspace\Service\UserService;
use OCA\Workspace\Service\WorkspaceService;
use OCA\Workspace\Space\SpaceManager;
use OCP\AppFramework\Http;
use OCP\AppFramework\Services\IAppConfig;
use OCP\IGroup;
use OCP\IGroupManager;
use OCP\IUser;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ConnectedGroupControllerTest extends TestCase {

	private MockObject&GroupfolderHelper $folderHelper;
	private MockObject&IGroupManager $groupManager;
	private MockObject&SpaceMapper $spaceMapper;
	private MockObject&SpaceManager $spaceManager;
	private MockObject&UserService $userService;
	private MockObject&ConnectableGroupChecker $connectableGroupChecker;
	private MockObject&IAppConfig $appConfig;

	private ConnectedGroupController $controller;

	public function setUp(): void {
		parent::setUp();

		$this->folderHelper = $this->createMock(GroupfolderHelper::class);
		$this->groupManager = $this->createMock(IGroupManager::class);
		$this->spaceMapper = $this->createMock(SpaceMapper::class);
		$this->spaceManager = $this->createMock(SpaceManager::class);
		$this->userService = $this->createMock(UserService::class);
		$this->connectableGroupChecker = $this->createMock(ConnectableGroupChecker::class);
		$this->appConfig = $this->createMock(IAppConfig::class);

		$this->controller = new ConnectedGroupController(
			$this->folderHelper,
			$this->createMock(LoggerInterface::class),
			$this->createMock(RootFolder::class),
			$this->groupManager,
			$this->createMock(AdminGroup::class),
			$this->createMock(AdminUserGroup::class),
			$this->spaceMapper,
			$this->spaceManager,
			$this->createMock(UserGroup::class),
			$this->userService,
			$this->createMock(WorkspaceService::class),
			$this->connectableGroupChecker,
			$this->appConfig,
		);
	}

	private function addedGroupDisabled(bool $disabled): void {
		$this->appConfig
			->method('getAppValueBool')
			->with('added_group_disabled', false)
			->willReturn($disabled);
	}

	private function group(string $gid): MockObject&IGroup {
		$member = $this->createMock(IUser::class);
		$member->method('getUID')->willReturn('alice');
		$member->method('isEnabled')->willReturn(true);

		$group = $this->createMock(IGroup::class);
		$group->method('getGID')->willReturn($gid);
		$group->method('getUsers')->willReturn([$member]);

		return $group;
	}

	public function testRefusesWhenAddingGroupsIsDisabled(): void {
		$this->addedGroupDisabled(true);

		// A group that could otherwise be connected: only the setting refuses it.
		$this->groupManager->method('get')->willReturn($this->group('Marketing'));
		$this->connectableGroupChecker
			->expects($this->never())
			->method('canBeConnected');

		$this->folderHelper
			->expects($this->never())
			->method('addApplicableGroup');

		$response = $this->controller->addGroup(3, 'Marketing');

		$this->assertSame(Http::STATUS_FORBIDDEN, $response->getStatus());
		$this->assertSame('Adding groups to a workspace is disabled', $response->getData()['message']);
	}

	public function testRefusesAGroupThatCannotBeConnected(): void {
		$this->addedGroupDisabled(false);

		$group = $this->group('admin');
		$this->groupManager->method('get')->with('admin')->willReturn($group);

		$this->connectableGroupChecker
			->expects($this->once())
			->method('canBeConnected')
			->with($group)
			->willReturn(false);

		$this->folderHelper
			->expects($this->never())
			->method('addApplicableGroup');

		$response = $this->controller->addGroup(3, 'admin');

		$this->assertSame(Http::STATUS_FORBIDDEN, $response->getStatus());
		$this->assertArrayNotHasKey('users', $response->getData());
	}

	public function testAnswersTheSameForAGroupThatDoesNotExist(): void {
		$this->addedGroupDisabled(false);

		$this->groupManager->method('get')->with('ghost')->willReturn(null);

		$this->folderHelper
			->expects($this->never())
			->method('addApplicableGroup');

		$refused = $this->controller->addGroup(3, 'ghost');

		$this->assertSame(Http::STATUS_FORBIDDEN, $refused->getStatus());
		$this->assertSame('The group ghost cannot be added to a workspace', $refused->getData()['message']);
	}

	public function testConnectsAGroupTheUserCanShareWith(): void {
		$this->addedGroupDisabled(false);

		$group = $this->group('Marketing');
		$this->groupManager->method('get')->with('Marketing')->willReturn($group);
		$this->connectableGroupChecker->method('canBeConnected')->willReturn(true);

		$space = new Space();
		$space->setSpaceId(3);
		$space->setSpaceName('Espace03');
		$space->setGroupfolderId(7);
		$this->spaceMapper->method('find')->with(3)->willReturn($space);
		$this->spaceManager->method('get')->with(3)->willReturn(['id' => 3, 'groups' => []]);

		$this->userService
			->method('formatUser')
			->willReturn(['uid' => 'alice', 'groups' => [], 'is_connected' => true]);

		$this->folderHelper
			->expects($this->once())
			->method('addApplicableGroup')
			->with(7, 'Marketing');

		$response = $this->controller->addGroup(3, 'Marketing');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertTrue($response->getData()['success']);
	}
}
