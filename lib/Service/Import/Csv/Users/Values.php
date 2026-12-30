<?php

namespace OCA\Workspace\Service\Import\Csv\Users;

class Values {
	public const ROLES = [
		'user',
		'u',
		'wm',
	];

	/** Horizontal spaces, the non-breaking space (U+00A0) included. */
	private const SPACES = '\h';

	/** ASCII control characters: tab, line breaks, DEL... */
	private const CONTROL_CHARACTERS = '\x00-\x1F\x7F';

	/** Zero-width space, non-joiner and joiner (U+200B to U+200D), byte order mark (U+FEFF). */
	private const ZERO_WIDTH_CHARACTERS = '\x{200B}-\x{200D}\x{FEFF}';

	private const CHARACTERS_TO_CLEAN = '[' . self::SPACES . self::CONTROL_CHARACTERS . self::ZERO_WIDTH_CHARACTERS . ']';

	/** Matches the characters to clean at the start or at the end of a value. */
	private const EDGES_PATTERN = '/^' . self::CHARACTERS_TO_CLEAN . '+|' . self::CHARACTERS_TO_CLEAN . '+$/u';

	/**
	 * Removes spaces and invisible characters (U+00A0, U+200B...) around a
	 * value, as pasted from a web page or a spreadsheet. Characters inside the
	 * value are kept: removing them could name another user.
	 */
	public static function clean(string $value): string {
		// Excel saves CSV files in Windows-1252 by default.
		// shortcut: the encoding is guessed per value, so a Windows-1252 value whose bytes form valid UTF-8 ("Ã©") is read as UTF-8; detect it once per file in CsvReader if mixed readings show up.
		if (!mb_check_encoding($value, 'UTF-8')) {
			$value = mb_convert_encoding($value, 'UTF-8', 'Windows-1252');
		}

		return preg_replace(self::EDGES_PATTERN, '', $value);
	}
}
