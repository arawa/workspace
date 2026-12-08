<?php

namespace OCA\Workspace\Files\Csv\ImportUsers;

use OCA\Workspace\Exceptions\Notifications\InvalidCsvFormatException;
use OCA\Workspace\Roles;
use OCA\Workspace\Users\Formatter\UserImportedFormatter;
use OCP\IL10N;
use OCP\IUser;

/**
 * A user can be named twice in a file (username on one row, e-mail address on
 * another). This keeps one entry per user.
 */
class UsersMerger {
	public function __construct(
		private IL10N $translate,
	) {
	}

	/**
	 * @param UserImportedFormatter[] $rows
	 * @param array<string, IUser> $usersByValue the user found for each value of the "user" column
	 * @return array<string, array{user: IUser, role: string}> keyed by uid
	 * @throws InvalidCsvFormatException when a user has a manager role on one row and a user role on another
	 */
	public function merge(array $rows, array $usersByValue): array {
		$merged = [];
		$valuesInFile = [];
		$conflicts = [];

		foreach ($rows as $row) {
			$user = $usersByValue[$row->uid];
			$uid = $user->getUID();
			// The roles are already checked: anything but "wm" is "u" or "user". The front end only knows "user".
			$role = strtolower($row->role) === Roles::Admin ? Roles::Admin : Roles::User;
			$valuesInFile[$uid][$row->uid] = $row->uid;

			if (!isset($merged[$uid])) {
				$merged[$uid] = ['user' => $user, 'role' => $role];
			} elseif ($merged[$uid]['role'] !== $role) {
				$conflicts[$uid] = $uid;
			}
		}

		if ($conflicts !== []) {
			// The uid can be an LDAP UUID: show what the file says instead.
			$lines = array_map(fn ($uid) => implode(', ', $valuesInFile[$uid]), $conflicts);

			throw new InvalidCsvFormatException(
				$this->translate->t('Error: conflicting roles'),
				$this->translate->t('These users have several different roles in the file. Keep one role per user and repeat the process:<br>')
					. '- ' . implode('<br>- ', $lines)
			);
		}

		return $merged;
	}
}
