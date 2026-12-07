<?php

namespace OCA\Workspace\Files\Csv\ImportUsers;

class Values {
	public const ROLES = [
		'user',
		'u',
		'wm',
	];

	/**
	 * Values pasted from a web page or a spreadsheet keep invisible characters
	 * (U+00A0, U+200B...) that plain trim() leaves in place.
	 */
	public static function clean(string $value): string {
		$visible = preg_replace('/[\x00-\x1F\x7F\x{200B}-\x{200D}\x{FEFF}]/u', '', $value);

		// preg_replace fails on a file that is not UTF-8.
		if ($visible === null) {
			return trim($value);
		}

		return preg_replace('/^\h+|\h+$/u', '', $visible);
	}
}
