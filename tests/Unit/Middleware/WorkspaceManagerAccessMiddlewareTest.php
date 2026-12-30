<?php

namespace OCA\Workspace\Tests\Unit\Middleware;

use OCA\Workspace\Attribute\WorkspaceManagerRequired;
use OCA\Workspace\Db\Space;
use OCA\Workspace\Exception\Middleware\ForbiddenException;
use OCA\Workspace\Middleware\WorkspaceManagerAccessMiddleware;
use OCA\Workspace\Service\User\UserService;
use OCA\Workspace\Service\Workspace\SpaceService;
use OCP\AppFramework\Controller;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class WorkspaceManagerAccessMiddlewareTest extends TestCase {
	private MockObject&UserService $userService;
	private MockObject&SpaceService $spaceService;
	private WorkspaceManagerAccessMiddleware $middleware;
	private Controller $controller;

	public function setUp(): void {
		$request = $this->createMock(IRequest::class);
		$request->method('getParam')->with('id')->willReturn('999');
		$this->userService = $this->createMock(UserService::class);
		$this->userService->method('isUserGeneralAdmin')->willReturn(false);
		$this->userService->method('isSpaceManager')->willReturn(true);
		$this->spaceService = $this->createMock(SpaceService::class);
		$this->middleware = new WorkspaceManagerAccessMiddleware($request, $this->userService, $this->spaceService);

		$this->controller = new class('workspace', $request) extends Controller {
			#[WorkspaceManagerRequired]
			public function find(): void {
			}
		};
	}

	/**
	 * Runs before RequireExistingSpaceMiddleware: a missing workspace must be
	 * refused like another one's, not crash on null.
	 */
	public function testRefusesAWorkspaceThatDoesNotExist(): void {
		$this->spaceService->method('find')->willReturn(null);

		$this->expectException(ForbiddenException::class);

		$this->middleware->beforeController($this->controller, 'find');
	}

	public function testLetsTheManagerOfTheWorkspaceThrough(): void {
		$space = new Space();
		$space->setSpaceId(999);
		$space->setGroupfolderId(1);
		$space->setSpaceName('Espace999');
		$this->spaceService->method('find')->willReturn($space);
		$this->userService->method('isSpaceManagerOfSpace')->willReturn(true);

		$this->middleware->beforeController($this->controller, 'find');

		$this->addToAssertionCount(1);
	}
}
