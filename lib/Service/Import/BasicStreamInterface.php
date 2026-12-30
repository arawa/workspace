<?php

namespace OCA\Workspace\Service\Import;

interface BasicStreamInterface {
	public function open(?string $path = null);
	public function close();
}
