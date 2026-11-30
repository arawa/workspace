<?php

namespace OCA\Workspace\Middleware;

use Exception;
use OCA\Workspace\Attribute\RequireGroupInSpace;
use OCA\Workspace\Exceptions\Middleware\ForbiddenException;
use OCA\Workspace\Service\Group\WorkspaceGroupPolicy;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\Response;
use OCP\AppFramework\Middleware;
use OCP\AppFramework\OCSController;
use OCP\IRequest;
use Psr\Log\LoggerInterface;

class RequireGroupInSpaceMiddleware extends Middleware {

	public function __construct(
		private IRequest $request,
		private LoggerInterface $logger,
		private WorkspaceGroupPolicy $workspaceGroupPolicy,
	) {
	}

	public function beforeController(Controller $controller, string $methodName) {
		if (!$this->hasAttribute($controller, $methodName)) {
			return;
		}

		$spaceId = (int)$this->request->getParam('id');
		$gid = (string)$this->request->getParam('gid');

		// The workspace's groups only hold existing groups: a missing one is
		// refused here, with the same message as another workspace's.
		if (!$this->workspaceGroupPolicy->isOwnGroup($spaceId, $gid)) {
			$this->logger->warning("Refused to act on the {$gid} group, which is not a group of the workspace {$spaceId}.");
			throw new ForbiddenException("Group {$gid} does not belong to the workspace {$spaceId}.");
		}
	}

	// Limited to the methods with the attribute: the access middlewares throw
	// the same exception and shape their own answer.
	public function afterException(Controller $controller, string $methodName, Exception $exception): Response {
		if ($controller instanceof OCSController
			&& $exception instanceof ForbiddenException
			&& $this->hasAttribute($controller, $methodName)) {
			return new JSONResponse([
				'message' => $exception->getMessage()
			], $exception->getCode());
		}

		throw $exception;
	}

	private function hasAttribute(Controller $controller, string $methodName): bool {
		$reflectionMethod = new \ReflectionMethod($controller, $methodName);

		return !empty($reflectionMethod->getAttributes(RequireGroupInSpace::class));
	}
}
