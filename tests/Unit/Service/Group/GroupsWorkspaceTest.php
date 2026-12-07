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

use OCA\Workspace\AppInfo\Application;
use OCA\Workspace\Service\Group\GroupsWorkspace;
use OCA\Workspace\Service\Group\UserGroup;
use OCA\Workspace\Service\Group\WorkspaceManagerGroup;
use OCP\AppFramework\Services\IAppConfig;
use OCP\IAppConfig as IGlobalAppConfig;
use OCP\IGroupManager;
use OCP\Server;
use PHPUnit\Framework\TestCase;

class GroupsWorkspaceTest extends TestCase {
	public function tearDown(): void {
		// Leave no prefix behind for the other tests.
		$this->resetDisplayPrefixes();

		parent::tearDown();
	}

	/**
	 * On Nextcloud 32+ with PHP 8.4, the injected group services are lazy ghosts,
	 * so no constructor has set the prefixes when a static getter is called.
	 */
	public function testDisplayPrefixesAreReadWhenNoInstanceWasBuilt(): void {
		$this->resetDisplayPrefixes();
		$appConfig = Server::get(IGlobalAppConfig::class);

		$this->assertSame(
			$appConfig->getValueString(Application::APP_ID, 'DISPLAY_PREFIX_MANAGER_GROUP', GroupsWorkspace::DEFAULT_DISPLAY_PREFIX_MANAGER_GROUP),
			WorkspaceManagerGroup::getDisplayPrefixManagerGroup()
		);
		$this->assertSame(
			$appConfig->getValueString(Application::APP_ID, 'DISPLAY_PREFIX_USER_GROUP', GroupsWorkspace::DEFAULT_DISPLAY_PREFIX_USER_GROUP),
			UserGroup::getDisplayPrefixUserGroup()
		);
	}

	public function testDisplayPrefixesSetByAnInstanceAreKept(): void {
		$this->resetDisplayPrefixes();
		$appConfig = $this->createMock(IAppConfig::class);
		$appConfig
			->method('getAppValue')
			->willReturnCallback(fn (string $key) => $key === 'DISPLAY_PREFIX_USER_GROUP' ? 'Users-' : 'Managers-')
		;

		new UserGroup($this->createMock(IGroupManager::class), $appConfig);

		$this->assertSame('Managers-', WorkspaceManagerGroup::getDisplayPrefixManagerGroup());
		$this->assertSame('Users-', UserGroup::getDisplayPrefixUserGroup());
	}

	private function resetDisplayPrefixes(): void {
		$class = new \ReflectionClass(GroupsWorkspace::class);
		$class->setStaticPropertyValue('DISPLAY_PREFIX_MANAGER_GROUP', null);
		$class->setStaticPropertyValue('DISPLAY_PREFIX_USER_GROUP', null);
	}
}
