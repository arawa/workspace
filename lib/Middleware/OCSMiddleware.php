<?php

namespace OCA\Workspace\Middleware;

use Exception;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\Response;
use OCP\AppFramework\Middleware;
use OCP\AppFramework\OCSController;
use Psr\Log\LoggerInterface;

/**
 * Default Middleware for OCS Controllers which catch exceptions not handled by other middleware.
 */
class OCSMiddleware extends Middleware {
	public function __construct(
		private LoggerInterface $logger,
	) {
	}

	public function afterException(Controller $controller, string $methodName, Exception $exception): Response {
		if ($controller instanceof OCSController) {
			$status = (int)$exception->getCode();

			// A client error (4xx) carries a message meant for the caller.
			if ($status >= 400 && $status < 500) {
				return new JSONResponse([
					'message' => $exception->getMessage(),
				], $status);
			}

			// Anything else is a server error, or an unexpected one (e.g. a
			// TypeError wrapped by the dispatcher, with no HTTP status): its
			// message may hold internal details (paths, queries...), so it is
			// logged and the caller only gets a generic message.
			$this->logger->error($exception->getMessage(), ['exception' => $exception]);

			return new JSONResponse([
				'message' => 'Internal server error',
			], Http::STATUS_INTERNAL_SERVER_ERROR);
		}

		throw $exception;
	}
}
