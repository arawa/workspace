<?php

namespace OCA\Workspace\Tests\Unit\Middleware;

use OCA\Workspace\Attribute\RequireGroupInSpace;
use OCA\Workspace\Exception\Middleware\ForbiddenException;
use OCA\Workspace\Middleware\RequireGroupInSpaceMiddleware;
use OCA\Workspace\Service\Group\WorkspaceGroupPolicy;
use OCA\Workspace\Service\Workspace\SpaceManager;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\OCSController;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class RequireGroupInSpaceMiddlewareTest extends TestCase {

	private MockObject&IRequest $request;
	private MockObject&SpaceManager $spaceManager;

	private OCSController $controller;
	private RequireGroupInSpaceMiddleware $middleware;

	public function setUp(): void {
		parent::setUp();

		$this->request = $this->createMock(IRequest::class);
		$this->spaceManager = $this->createMock(SpaceManager::class);

		// Not a mock: a mock's methods lose their attributes.
		$this->controller = new class('workspace', $this->createMock(IRequest::class)) extends OCSController {
			#[RequireGroupInSpace]
			public function withAttribute(): void {
			}

			public function withoutAttribute(): void {
			}
		};

		$this->middleware = new RequireGroupInSpaceMiddleware(
			$this->request,
			$this->createMock(LoggerInterface::class),
			new WorkspaceGroupPolicy($this->spaceManager),
		);
	}

	/**
	 * Workspace 1 as SpaceManager::get() returns it. Only existing groups are
	 * listed, and a Nextcloud group named G-Compta lands among the `groups`
	 * because of its name.
	 */
	private function mockWorkspaceOne(): void {
		$this->spaceManager
			->method('get')
			->with(1)
			->willReturn([
				'id' => 1,
				'groups' => [
					'SPACE-GE-1' => ['displayName' => 'WM-Espace01'],
					'SPACE-U-1' => ['displayName' => 'U-Espace01'],
					'SPACE-G-HR-1' => ['displayName' => 'G-HR-Espace01'],
					'Finance-1' => ['displayName' => 'G-Finance-Espace01'],
					'Compta' => ['displayName' => 'G-Compta'],
				],
				'added_groups' => (object)['Marketing' => ['displayName' => 'Marketing']],
			])
		;
	}

	private function mockRequest(string $gid): void {
		$this->request
			->method('getParam')
			->willReturnMap([
				['id', null, '1'],
				['gid', null, $gid],
			])
		;
	}

	/**
	 * @dataProvider groupOfTheWorkspaceProvider
	 */
	public function testLetsAGroupOfTheWorkspaceThrough(string $gid): void {
		$this->mockWorkspaceOne();
		$this->mockRequest($gid);

		$this->middleware->beforeController($this->controller, 'withAttribute');

		$this->addToAssertionCount(1);
	}

	public static function groupOfTheWorkspaceProvider(): array {
		return [
			'its user group' => ['SPACE-U-1'],
			'its manager group' => ['SPACE-GE-1'],
			'a subgroup' => ['SPACE-G-HR-1'],
			'a subgroup created before 3.0' => ['Finance-1'],
		];
	}

	/**
	 * @dataProvider groupOutsideTheWorkspaceProvider
	 */
	public function testRefusesAGroupOutsideTheWorkspaceWhetherItExistsOrNot(string $gid): void {
		$this->mockWorkspaceOne();
		$this->mockRequest($gid);

		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage("Group {$gid} does not belong to the workspace 1.");

		$this->middleware->beforeController($this->controller, 'withAttribute');
	}

	public static function groupOutsideTheWorkspaceProvider(): array {
		return [
			'a group that does not exist' => ['missing-group'],
			'a group of another workspace' => ['SPACE-G-HR-2'],
			'a group added to the workspace' => ['Marketing'],
			'a Nextcloud group named like a subgroup, attached to the workspace' => ['Compta'],
			'a group unrelated to any workspace' => ['admin'],
		];
	}

	public function testIgnoresAMethodWithoutTheAttribute(): void {
		$this->spaceManager
			->expects($this->never())
			->method('get')
		;

		$this->middleware->beforeController($this->controller, 'withoutAttribute');
	}

	public function testAnswersTheRefusalWithA403(): void {
		$response = $this->middleware->afterException(
			$this->controller,
			'withAttribute',
			new ForbiddenException('Group admin does not belong to the workspace 1.'),
		);

		$this->assertInstanceOf(JSONResponse::class, $response);
		$this->assertSame(Http::STATUS_FORBIDDEN, $response->getStatus());
		$this->assertSame(['message' => 'Group admin does not belong to the workspace 1.'], $response->getData());
	}

	public function testLeavesTheRefusalsOfOtherMethodsToTheirMiddleware(): void {
		$exception = new ForbiddenException('You cannot access to this ressource');

		$this->expectExceptionObject($exception);

		$this->middleware->afterException($this->controller, 'withoutAttribute', $exception);
	}
}
