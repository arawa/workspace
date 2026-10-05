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

use OCA\Workspace\Controller\WorkspaceController;
use OCA\Workspace\Db\SpaceMapper;
use OCA\Workspace\Folder\RootFolder;
use OCA\Workspace\Helper\GroupfolderHelper;
use OCA\Workspace\Service\Formatter\WorkspaceFormatter;
use OCA\Workspace\Service\User\UserFormatter;
use OCA\Workspace\Service\UserService;
use OCA\Workspace\Service\WorkspaceService;
use OCA\Workspace\Space\SpaceManager;
use OCP\AppFramework\Http;
use OCP\AppFramework\Services\IAppConfig;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IUserManager;
use OCP\IUserSession;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class WorkspaceControllerTest extends TestCase {

	private MockObject&IRequest $request;
	private MockObject&GroupfolderHelper $folderHelper;
	private MockObject&IGroupManager $groupManager;
	private MockObject&RootFolder $rootFolder;
	private MockObject&IUserManager $userManager;
	private MockObject&LoggerInterface $logger;
	private MockObject&IUserSession $userSession;
	private MockObject&SpaceMapper $spaceMapper;
	private MockObject&UserService $userService;
	private MockObject&WorkspaceFormatter $workspaceFormatter;
	private MockObject&WorkspaceService $workspaceService;
	private MockObject&UserFormatter $userFormatter;
	private MockObject&SpaceManager $spaceManager;
	private MockObject&IAppConfig $appConfig;

	private WorkspaceController $controller;

	private const ROOT_STORAGE_ID = 2;

	public function setUp(): void {
		parent::setUp();

		$this->request = $this->createMock(IRequest::class);
		$this->folderHelper = $this->createMock(GroupfolderHelper::class);
		$this->groupManager = $this->createMock(IGroupManager::class);
		$this->rootFolder = $this->createMock(RootFolder::class);
		$this->userManager = $this->createMock(IUserManager::class);
		$this->logger = $this->createMock(LoggerInterface::class);
		$this->userSession = $this->createMock(IUserSession::class);
		$this->spaceMapper = $this->createMock(SpaceMapper::class);
		$this->userService = $this->createMock(UserService::class);
		$this->workspaceFormatter = $this->createMock(WorkspaceFormatter::class);
		$this->workspaceService = $this->createMock(WorkspaceService::class);
		$this->userFormatter = $this->createMock(UserFormatter::class);
		$this->spaceManager = $this->createMock(SpaceManager::class);
		$this->appConfig = $this->createMock(IAppConfig::class);

		$this->rootFolder
			->expects($this->any())
			->method('getRootFolderStorageId')
			->willReturn(self::ROOT_STORAGE_ID)
		;

		$this->controller = new WorkspaceController(
			$this->request,
			$this->folderHelper,
			$this->groupManager,
			$this->rootFolder,
			$this->userManager,
			$this->logger,
			$this->userSession,
			$this->spaceMapper,
			$this->userService,
			$this->workspaceFormatter,
			$this->workspaceService,
			$this->userFormatter,
			$this->spaceManager,
			$this->appConfig,
			'workspace'
		);
	}

	public function testCreateWorkspaceIsRefusedToAUserNotAllowedToCreate(): void {
		$this->userService->method('canCreateWorkspace')->willReturn(false);

		$this->spaceManager->expects($this->never())->method('create');

		$actual = $this->controller->createWorkspace('Espace99');

		$this->assertSame(Http::STATUS_FORBIDDEN, $actual->getStatus());
	}

	public function testCreateWorkspaceCreatesForAUserAllowedToCreate(): void {
		$this->userService->method('canCreateWorkspace')->willReturn(true);
		$this->userService->method('isSpaceManager')->willReturn(false);

		$this->spaceManager
			->expects($this->once())
			->method('create')
			->with('Espace99')
			->willReturn(['id' => 99, 'name' => 'Espace99'])
		;

		$actual = $this->controller->createWorkspace('Espace99');

		$this->assertSame(Http::STATUS_OK, $actual->getStatus());
		$this->assertSame(Http::STATUS_CREATED, $actual->getData()['statuscode']);
	}
}
