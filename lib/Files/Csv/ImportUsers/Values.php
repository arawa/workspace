<?php

namespace OCA\Workspace\Files\Csv\ImportUsers;

class Values {
	public const ROLES = [
		'user',
		'u',
		'wm',
	];

	/**
	 * Removes spaces and invisible characters (U+00A0, U+200B...) around a
	 * value, as pasted from a web page or a spreadsheet. Characters inside the
	 * value are kept: removing them could name another user.
	 */
	public static function clean(string $value): string {
		// Excel saves CSV files in Windows-1252 by default.
		if (!mb_check_encoding($value, 'UTF-8')) {
			$value = mb_convert_encoding($value, 'UTF-8', 'Windows-1252');
		}

		return preg_replace('/^[\h\x00-\x1F\x7F\x{200B}-\x{200D}\x{FEFF}]+|[\h\x00-\x1F\x7F\x{200B}-\x{200D}\x{FEFF}]+$/u', '', $value);
	}
}
