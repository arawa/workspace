<?php

namespace OCA\Workspace\Tests\Unit\Service\Import;

use OCA\Workspace\Exception\Notification\BadMimeType;
use OCA\Workspace\Service\Import\CsvImportErrorService;
use OCP\AppFramework\Http;
use OCP\IL10N;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class CsvImportErrorServiceTest extends TestCase {
	private MockObject&LoggerInterface $logger;
	private CsvImportErrorService $service;

	public function setUp(): void {
		$this->logger = $this->createMock(LoggerInterface::class);

		$translate = $this->createMock(IL10N::class);
		$translate->method('t')->willReturnArgument(0);

		$this->service = new CsvImportErrorService($translate, $this->logger);
	}

	public function testShowsTheMessageOfANotificationError(): void {
		$this->logger->expects($this->never())->method('error');

		$error = $this->service->fromException(
			new BadMimeType('Error in file format', 'The file must be in <b>CSV format</b>.')
		);

		$this->assertSame(Http::STATUS_BAD_REQUEST, $error->getStatusCode());
		$this->assertSame(
			['data' => ['title' => 'Error in file format', 'message' => 'The file must be in <b>CSV format</b>.']],
			$error->format()
		);
	}

	/**
	 * The message of an unexpected error may hold a query or an absolute
	 * path: it is logged, and neither it nor the trace is sent.
	 */
	public static function unexpectedErrors(): array {
		return [
			'exception' => [new \RuntimeException('SQLSTATE[42P01]: relation "oc_work_spaces" in /var/www/html/lib/private/DB/Connection.php', 42)],
			'error' => [new \ValueError('mime_content_type(): Argument #1 ($filename) cannot be empty')],
		];
	}

	/**
	 * @dataProvider unexpectedErrors
	 */
	public function testHidesTheDetailsOfAnUnexpectedError(\Throwable $exception): void {

		$this->logger
			->expects($this->once())
			->method('error')
			->with($this->anything(), ['exception' => $exception]);

		$error = $this->service->fromException($exception);

		$this->assertSame(Http::STATUS_INTERNAL_SERVER_ERROR, $error->getStatusCode());
		$this->assertSame(
			['data' => ['title' => 'Unknown error', 'message' => 'Unable to import the users of this file. Please try again or contact your administrator.']],
			$error->format()
		);
	}
}
