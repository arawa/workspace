<?php

namespace OCA\Workspace\Tests\Unit\Controller;

use OCA\Workspace\Controller\FileCSVController;
use OCA\Workspace\Files\Csv\CheckMimeType;
use OCA\Workspace\Files\Csv\ImportUsers\HeaderValidator;
use OCA\Workspace\Files\Csv\ImportUsers\Parser;
use OCA\Workspace\Files\Csv\ImportUsers\UsersMerger;
use OCA\Workspace\Files\Csv\ImportUsers\ValuesValidator;
use OCA\Workspace\Service\Csv\CsvImportErrorService;
use OCA\Workspace\Space\SpaceManager;
use OCA\Workspace\User\UserFinder;
use OCA\Workspace\Users\UserFormatter;
use OCP\Files\IRootFolder;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class FileCSVControllerTest extends TestCase {
	private string $path;
	private FileCSVController $controller;

	/** @var array<string, IUser> users known to the instance, by username and e-mail */
	private array $users;

	public function setUp(): void {
		$this->path = tempnam(sys_get_temp_dir(), 'csv');

		$alice = $this->createConfiguredMock(IUser::class, ['getUID' => 'alice']);
		$this->users = [
			'alice' => $alice,
			'alice@example.com' => $alice,
			'bob' => $this->createConfiguredMock(IUser::class, ['getUID' => 'bob']),
		];

		$translate = $this->createMock(IL10N::class);
		$translate->method('t')->willReturnCallback(fn ($text, $params = []) => vsprintf($text, $params));

		$request = $this->createMock(IRequest::class);
		$request->method('getUploadedFile')->willReturn(['tmp_name' => $this->path]);

		$userFinder = $this->createMock(UserFinder::class);
		$userFinder->method('findUser')->willReturnCallback(fn ($value) => $this->users[$value] ?? null);

		$userFormatter = $this->createMock(UserFormatter::class);
		$userFormatter->method('formatUser')->willReturnCallback(
			fn (IUser $user, array $space, string $role) => ['uid' => $user->getUID(), 'role' => $role]
		);

		$spaceManager = $this->createMock(SpaceManager::class);
		$spaceManager->method('get')->willReturn(['id' => 1]);

		$this->controller = new FileCSVController(
			'workspace',
			$request,
			$userFinder,
			$userFormatter,
			$this->createConfiguredMock(CheckMimeType::class, ['checkOnArray' => true]),
			$this->createConfiguredMock(HeaderValidator::class, ['validate' => true]),
			new Parser(),
			$this->createMock(IUserSession::class),
			$spaceManager,
			$translate,
			$this->createMock(IRootFolder::class),
			new ValuesValidator(),
			new CsvImportErrorService($translate, $this->createMock(LoggerInterface::class)),
			new UsersMerger($translate),
		);
	}

	public function tearDown(): void {
		unlink($this->path);
	}

	public function testReturnsAListWithOneEntryPerUser(): void {
		file_put_contents($this->path, "user,role\nalice,u\nalice@example.com,user\nbob,WM\n");

		$response = $this->controller->import(1);

		$this->assertSame(200, $response->getStatus());
		$this->assertSame(
			[['uid' => 'alice', 'role' => 'u'], ['uid' => 'bob', 'role' => 'wm']],
			$response->getData()
		);
	}

	public function testReportsUnknownUsersBeforeMerging(): void {
		file_put_contents($this->path, "user,role\nalice,u\nalice@example.com,wm\nnobody,u\n");

		$response = $this->controller->import(1);

		$this->assertSame(403, $response->getStatus());
		$this->assertStringContainsString('- nobody', $response->getData()['data']['message']);
	}

	public function testListsOnlyTheBadRolesAsWrittenInTheFile(): void {
		file_put_contents($this->path, "user,role\nalice,WM\nbob, Admin \n");

		$response = $this->controller->import(1);

		$message = $response->getData()['data']['message'];
		$this->assertSame(400, $response->getStatus());
		$this->assertStringContainsString('<b>bob</b> has the <b>Admin</b> role', $message);
		$this->assertStringNotContainsString('alice', $message);
	}
}
