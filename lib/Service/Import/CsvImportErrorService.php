<?php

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
 */

namespace OCA\Workspace\Service\Import;

use OCA\Workspace\Dto\Notification\ToastMessager;
use OCA\Workspace\Exception\Notification\AbstractNotificationException;
use OCA\Workspace\Formatter\Notification\ErrorResponseFormatter;
use OCP\AppFramework\Http;
use OCP\IL10N;
use Psr\Log\LoggerInterface;

/**
 * Builds the errors of a CSV import of users, for the controller to send.
 */
class CsvImportErrorService {
	public function __construct(
		private IL10N $translate,
		private LoggerInterface $logger,
	) {
	}

	/**
	 * An expected error (bad format, unknown users...) carries a message meant
	 * for the user. The message of an unexpected one, an \Error included, may
	 * hold internal details (paths, queries...): it is logged, and the user
	 * gets a generic message.
	 */
	public function fromException(\Throwable $exception): ErrorResponseFormatter {
		if ($exception instanceof AbstractNotificationException) {
			return new ErrorResponseFormatter(
				new ToastMessager($exception->getTitle(), $exception->getMessage()),
				$exception->getCode()
			);
		}

		$this->logger->error('Unexpected error while importing users from a CSV file', ['exception' => $exception]);

		return new ErrorResponseFormatter(
			new ToastMessager(
				$this->translate->t('Unknown error'),
				$this->translate->t('Unable to import the users of this file. Please try again or contact your administrator.')
			),
			Http::STATUS_INTERNAL_SERVER_ERROR
		);
	}
}
