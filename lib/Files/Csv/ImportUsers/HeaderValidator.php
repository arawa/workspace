<?php

namespace OCA\Workspace\Files\Csv\ImportUsers;

use OCA\Workspace\Files\BasicStreamInterface;
use OCA\Workspace\Files\Csv\CsvReader;
use OCA\Workspace\Files\Csv\CsvValidatorInterface;

class HeaderValidator implements CsvValidatorInterface {
	public function validate(BasicStreamInterface $file): bool {
		$headers = (new CsvReader($file))->headers;

		return HeaderExtractor::getIndex(Header::DISPLAY_NAME, $headers) !== false
			&& HeaderExtractor::getIndex(Header::ROLE, $headers) !== false;
	}
}
