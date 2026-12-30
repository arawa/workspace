<?php

namespace OCA\Workspace\Exception\Notification;

abstract class AbstractNotificationException extends \Exception {

	public function __construct(
		private string $title,
		string $message,
		/**
		 * @var integer from OCP\AppFramework\Http
		 */
		int $code,
		private array $argsMessage = [],
	) {
		parent::__construct($message, $code);
	}

	public function getTitle(): string {
		return $this->title;
	}

	public function getArgsMessage(): array {
		return $this->argsMessage;
	}
}
