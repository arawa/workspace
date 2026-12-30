<?php

namespace OCA\Workspace\Tests\Unit\Middleware;

use OCA\Workspace\Attribute\RequireConnectedGroupInSpace;
use OCA\Workspace\Attribute\RequireExistingGroup;
use OCA\Workspace\Controller\ConnectedGroupController;
use OCA\Workspace\Exception\Middleware\ForbiddenException;
use OCA\Workspace\Middleware\RequireConnectedGroupInSpaceMiddleware;
use OCA\Workspace\Service\Group\WorkspaceGroupPolicy;
use OCA\Workspace\Service\Workspace\SpaceManager;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class RequireConnectedGroupInSpaceMiddlewareTest extends TestCase {

	private MockObject&IRequest $request;
	private MockObject&SpaceManager $spaceManager;

	private Controller $controller;
	private RequireConnectedGroupInSpaceMiddleware $middleware;

	public function setUp(): void {
		parent::setUp();

		$this->request = $this->createMock(IRequest::class);
		$this->spaceManager = $this->createMock(SpaceManager::class);

		// Not a mock: a mock's methods lose their attributes.
		$this->controller = new class('workspace', $this->createMock(IRequest::class)) extends Controller {
			#[RequireConnectedGroupInSpace]
			public function withAttribute(): void {
			}

			public function withoutAttribute(): void {
			}
		};

		$this->middleware = new RequireConnectedGroupInSpaceMiddleware(
			$this->request,
			$this->createMock(LoggerInterface::class),
			new WorkspaceGroupPolicy($this->spaceManager),
		);
	}

	/**
	 * Workspace 1 with Marketing attached, as SpaceManager::findAddedGroupIds()
	 * sorts it out: never its own groups, nor a missing group or a Nextcloud
	 * group named G-Compta.
	 */
	private function mockWorkspaceOne(): void {
		$this->spaceManager
			->method('findAddedGroupIds')
			->with(1)
			->willReturn(['Marketing'])
		;
	}

	private function mockRequest(string $gid): void {
		$this->request
			->method('getParam')
			->willReturnMap([
				['spaceId', null, '1'],
				['gid', null, $gid],
			])
		;
	}

	public function testLetsAnAttachedGroupThrough(): void {
		$this->mockWorkspaceOne();
		$this->mockRequest('Marketing');

		$this->middleware->beforeController($this->controller, 'withAttribute');

		$this->addToAssertionCount(1);
	}

	// The front end encodes a gid twice so that a "/" gets past Apache: the param is encoded once
	public function testDecodesTheGidOfTheRoute(): void {
		$this->spaceManager->method('findAddedGroupIds')->with(1)->willReturn(['R&D/Ops+1']);
		$this->mockRequest('R%26D%2FOps%2B1');

		$this->middleware->beforeController($this->controller, 'withAttribute');

		$this->addToAssertionCount(1);
	}

	/**
	 * @dataProvider groupNotAttachedProvider
	 */
	public function testRefusesAGroupNotAttachedWhetherItExistsOrNot(string $gid): void {
		$this->mockWorkspaceOne();
		$this->mockRequest($gid);

		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage("Group {$gid} is not attached to the workspace 1.");

		$this->middleware->beforeController($this->controller, 'withAttribute');
	}

	public static function groupNotAttachedProvider(): array {
		return [
			'a group that does not exist' => ['missing-group'],
			'its user group' => ['SPACE-U-1'],
			'a Nextcloud group named like a subgroup' => ['Compta'],
			'a group unrelated to the workspace' => ['admin'],
		];
	}

	public function testIgnoresAMethodWithoutTheAttribute(): void {
		$this->spaceManager
			->expects($this->never())
			->method('findAddedGroupIds')
		;

		$this->middleware->beforeController($this->controller, 'withoutAttribute');
	}

	public function testAnswersTheRefusalWithA403(): void {
		$response = $this->middleware->afterException(
			$this->controller,
			'withAttribute',
			new ForbiddenException('Group admin is not attached to the workspace 1.'),
		);

		$this->assertInstanceOf(JSONResponse::class, $response);
		$this->assertSame(Http::STATUS_FORBIDDEN, $response->getStatus());
		$this->assertSame(['message' => 'Group admin is not attached to the workspace 1.', 'success' => false], $response->getData());
	}

	public function testLeavesTheRefusalsOfOtherMethodsToTheirMiddleware(): void {
		$exception = new ForbiddenException('You cannot access to this ressource');

		$this->expectExceptionObject($exception);

		$this->middleware->afterException($this->controller, 'withoutAttribute', $exception);
	}

	/**
	 * ConnectedGroupController::removeGroup used to answer "does not exist"
	 * before any check, which told which groups exist.
	 */
	public function testRemovingAConnectedGroupRequiresAnAttachedGroup(): void {
		$reflectionMethod = new \ReflectionMethod(ConnectedGroupController::class, 'removeGroup');

		$this->assertCount(1, $reflectionMethod->getAttributes(RequireConnectedGroupInSpace::class));
		$this->assertSame([], $reflectionMethod->getAttributes(RequireExistingGroup::class));
	}
}
