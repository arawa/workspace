<?php

/**
 * @copyright Copyright (c) 2026 Arawa
 *
 * @author 2026 Baptiste Fotia <fotia.baptiste@hotmail.com>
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
 *
 */

namespace OCA\Workspace\Exceptions\Notifications;

use OCA\Workspace\Exceptions\AbstractNotification;
use OCP\AppFramework\Http;

/**
 * Raised when a group could not be checked before acting on it. The action is
 * refused rather than performed unchecked.
 */
class GroupCheckFailedException extends AbstractNotification {
	public function __construct($title, $message, $code = Http::STATUS_INTERNAL_SERVER_ERROR) {
		parent::__construct(title: $title, message: $message, code: $code);
	}
}
