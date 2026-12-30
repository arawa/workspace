<?php

namespace OCA\Workspace\Service\Import\Csv;

class LineLength {
	/** fgetcsv() reads the whole line; a fixed length splits a longer line into two records. */
	public const UNLIMITED = null;
}
