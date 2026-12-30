<?php

namespace OCA\Workspace\Validator\Import;

use OCA\Workspace\Service\Import\BasicStreamInterface;

interface CsvValidatorInterface {
	public function validate(BasicStreamInterface $file): bool;
}
