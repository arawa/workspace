<?php

namespace OCA\Workspace\Formatter\Notification;

use OCA\Workspace\Dto\Notification\ToastMessager;

/**
 * A formatter for a Response class type if an error is encounter.
 * It only holds what the user is shown: the exception details are logged, not sent.
 * @uses new ErrorResponseFormatter($notification, $statusCode)
 */
class ErrorResponseFormatter {
	public function __construct(
		private ToastMessager $notification,
		private int $statusCode,
	) {
	}

	public function getStatusCode(): int {
		return $this->statusCode;
	}

	public function format(): array {
		return [
			'data' => [
				'title' => $this->notification->getTitle(),
				'message' => $this->notification->getMessage(),
			],
		];
	}
}
