<?php

namespace OCA\Workspace\Middleware;

use Exception;
use OCA\Workspace\Attribute\RequireConnectedGroupInSpace;
use OCA\Workspace\Exceptions\Middleware\ForbiddenException;
use OCA\Workspace\Service\Group\WorkspaceGroupPolicy;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\Response;
use OCP\AppFramework\Middleware;
use OCP\IRequest;
use Psr\Log\LoggerInterface;

class RequireConnectedGroupInSpaceMiddleware extends Middleware {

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

		$spaceId = (int)$this->request->getParam('spaceId');
		// Still encoded once: the front end encodes a {gid} twice, see encodeGid() in src/services/Groups/functions.js
		$gid = rawurldecode((string)$this->request->getParam('gid'));

		// The attached groups only hold existing groups: a missing one is
		// refused here, with the same message as one that is not attached.
		if (!$this->workspaceGroupPolicy->isConnectedGroup($spaceId, $gid)) {
			$this->logger->warning("Refused to act on the {$gid} group, which is not attached to the workspace {$spaceId}.");
			throw new ForbiddenException("Group {$gid} is not attached to the workspace {$spaceId}.");
		}
	}

	// Limited to the methods with the attribute: the access middlewares throw
	// the same exception and shape their own answer.
	public function afterException(Controller $controller, string $methodName, Exception $exception): Response {
		if ($exception instanceof ForbiddenException
			&& $this->hasAttribute($controller, $methodName)) {
			return new JSONResponse([
				'message' => $exception->getMessage(),
				'success' => false,
			], $exception->getCode());
		}

		throw $exception;
	}

	private function hasAttribute(Controller $controller, string $methodName): bool {
		$reflectionMethod = new \ReflectionMethod($controller, $methodName);

		return !empty($reflectionMethod->getAttributes(RequireConnectedGroupInSpace::class));
	}
}
