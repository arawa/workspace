<?php

namespace OCA\Workspace\Validator\Import;

use OCA\Workspace\Service\Import\Csv\CsvReader;
use OCA\Workspace\Service\Import\Csv\LineLength;
use OCA\Workspace\Service\Import\Csv\Separator;
use OCA\Workspace\Service\Import\Csv\Users\Header;
use OCA\Workspace\Service\Import\FileInterface;

class StructureValidator {

	public static function checkCommaAllLines(FileInterface $file): bool {
		$handle = $file->open();
		$nbFieldsRequired = count(Header::FIELDS_REQUIRED);
		while (($data = fgetcsv($handle, LineLength::UNLIMITED, Separator::COMMA)) !== false) {
			if (!CsvReader::isBlank($data) && count($data) < $nbFieldsRequired) {
				return false;
			}
		}

		return true;
	}
}
