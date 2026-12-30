<?php

namespace OCA\Workspace\Service\Import\Csv;

use OCA\Workspace\Service\Import\BasicStreamInterface;
use OCA\Workspace\Service\Import\Csv\Users\Values;

/**
 * Use CscReader to read without consuming too much memory.
 */
class CsvReader {
	public readonly array $headers;

	public function __construct(
		private BasicStreamInterface $file,
	) {
		$handle = $file->open();
		$headers = fgetcsv($handle, LineLength::UNLIMITED, Separator::COMMA);
		$this->headers = array_map(fn (string $header) => strtolower(Values::clean($header)), $headers);
		$file->close();
	}

	/**
	 * A blank row is an empty line ([null]), spaces or invisible characters
	 * only, or only commas (",,") as spreadsheets export trailing rows.
	 */
	public static function isBlank(array $row): bool {
		// Each cell is cleaned alone: its encoding is guessed per value.
		foreach ($row as $cell) {
			if (Values::clean((string)$cell) !== '') {
				return false;
			}
		}

		return true;
	}

	public function read(): \Generator {
		$handle = $this->file->open();
		fgetcsv($handle, LineLength::UNLIMITED, Separator::COMMA);
		$nbHeaders = count($this->headers);

		try {
			while (($data = fgetcsv($handle, LineLength::UNLIMITED, Separator::COMMA)) !== false) {
				if (self::isBlank($data)) {
					continue;
				}

				// array_combine() throws a ValueError when a row has more or fewer fields than the header (e.g. a trailing comma).
				$data = array_pad(array_slice($data, 0, $nbHeaders), $nbHeaders, '');
				yield array_combine($this->headers, $data);
			}
		} catch (\Exception $reason) {
			throw new \Exception($reason->getMessage());
		} finally {
			$this->file->close();
		}
	}
}
