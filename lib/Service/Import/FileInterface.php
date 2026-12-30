<?php

namespace OCA\Workspace\Service\Import;

interface FileInterface extends BasicStreamInterface {
	public function getPath(): string;
	public function getSize(): false|int|float;
}
