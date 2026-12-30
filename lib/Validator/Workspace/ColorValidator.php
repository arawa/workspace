<?php

namespace OCA\Workspace\Validator\Workspace;

use OCA\Workspace\Exception\InvalidParamException;

class ColorValidator {
	/**
	 * The color is stored as it is and sent to every client of the app and
	 * of the API: only a 6-digit hexadecimal color code is accepted.
	 *
	 * @throws InvalidParamException
	 */
	public function validate(string $color): void {
		if (preg_match('/^#[0-9a-fA-F]{6}\z/', $color) !== 1) {
			throw new InvalidParamException('Color code must be a 6-digit hexadecimal color, such as #1a2b3c.');
		}
	}
}
