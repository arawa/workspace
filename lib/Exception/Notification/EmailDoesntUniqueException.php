<?php

namespace OCA\Workspace\Exception\Notification;

use OCP\AppFramework\Http;

class EmailDoesntUniqueException extends AbstractNotificationException {
	public function __construct(
		private string $title,
		string $message,
		int $code = Http::STATUS_BAD_REQUEST,
	) {
		parent::__construct($title, $message, $code);
	}
}
