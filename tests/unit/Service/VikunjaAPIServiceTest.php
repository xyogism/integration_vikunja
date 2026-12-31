<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Tests\Unit\Service;

use OCA\Vikunja\Service\ConfigService;
use OCA\Vikunja\Service\DateParser;
use OCA\Vikunja\Service\SecretService;
use OCA\Vikunja\Service\UrlValidator;
use OCA\Vikunja\Service\VikunjaAPIService;
use OCP\AppFramework\Services\IAppConfig;
use OCP\Http\Client\IClient;
use OCP\Http\Client\IClientService;
use OCP\Http\Client\IResponse;
use OCP\IConfig;
use OCP\IL10N;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class VikunjaAPIServiceTest extends TestCase {

	public function testMapTaskBuildsLinksFromTheAdminUrl(): void {
		$service = $this->service();
		$mapped = $service->mapTask('alice', [
			'id' => 9,
			'title' => '<script>alert(1)</script>',
			'description' => 'Notes',
			'done' => false,
			'due_date' => '2026-09-01T12:00:00Z',
			'start_date' => '0001-01-01T00:00:00Z',
			'project_id' => 2,
		]);

		$this->assertSame(9, $mapped['id']);
		$this->assertSame('<script>alert(1)</script>', $mapped['title']);
		$this->assertNull($mapped['start_date']);
		$this->assertSame('https://vikunja.example.com/tasks/9', $mapped['url']);
	}

	public function testRejectsPathTraversalInEndpoint(): void {
		$service = $this->service();
		$result = $service->request('tk_test', '../admin');
		$this->assertSame(400, $result['status']);
	}

	public function testMatchingHttpsHostAllowsLocalAddressAndDisablesRedirects(): void {
		$client = $this->createMock(IClient::class);
		$response = $this->createMock(IResponse::class);
		$response->method('getStatusCode')->willReturn(200);
		$response->method('getBody')->willReturn('{"username":"alice","name":"Alice"}');

		$client->expects($this->once())
			->method('get')
			->with(
				'https://vikunja.example.com/api/v2/user',
				$this->callback(function (array $options): bool {
					return ($options['nextcloud']['allow_local_address'] ?? false) === true
						&& ($options['allow_redirects'] ?? true) === false
						&& ($options['timeout'] ?? 0) === 15
						&& str_starts_with((string)($options['headers']['Authorization'] ?? ''), 'Bearer ');
				}),
			)
			->willReturn($response);

		$service = $this->service($client);
		$result = $service->probeConnection('alice', 'tk_test');
		$this->assertTrue($result['ok']);
		$this->assertSame('alice', $result['user_name']);
	}

	public function testNonMatchingHostDoesNotAllowLocalAddress(): void {
		$service = $this->service();
		$options = $service->requestOptions('https://127.0.0.1/api/v2/user', 'tk_test');
		$this->assertFalse($options['nextcloud']['allow_local_address']);
		$this->assertFalse($options['allow_redirects']);

		$portMismatch = $service->requestOptions('https://vikunja.example.com:8443/api/v2/user', 'tk_test');
		$this->assertFalse($portMismatch['nextcloud']['allow_local_address']);
	}

	public function testRedirectIsNotFollowedAndIsAnError(): void {
		$client = $this->createMock(IClient::class);
		$response = $this->createMock(IResponse::class);
		$response->method('getStatusCode')->willReturn(302);
		$response->method('getBody')->willReturn('redirect-body-must-not-leak');

		$client->expects($this->once())
			->method('get')
			->with(
				'https://vikunja.example.com/api/v2/user',
				$this->callback(static fn (array $options): bool => ($options['allow_redirects'] ?? true) === false),
			)
			->willReturn($response);

		$service = $this->service($client);
		$result = $service->request('tk_test', 'user');
		$this->assertSame(302, $result['status']);
		$this->assertSame('Vikunja returned an unexpected redirect', $result['error']);
		$this->assertStringNotContainsString('redirect-body-must-not-leak', (string)$result['error']);
	}

	public function testRemoteErrorBodyIsNotReturned(): void {
		$client = $this->createMock(IClient::class);
		$response = $this->createMock(IResponse::class);
		$response->method('getStatusCode')->willReturn(500);
		$response->method('getBody')->willReturn('{"message":"secret-remote-detail"}');
		$client->method('get')->willReturn($response);

		$service = $this->service($client);
		$result = $service->request('tk_test', 'user');
		$this->assertSame('Vikunja returned an error', $result['error']);
		$this->assertStringNotContainsString('secret-remote-detail', (string)$result['error']);
	}

	private function service(?IClient $client = null, string $serverUrl = 'https://vikunja.example.com'): VikunjaAPIService {
		$config = $this->createMock(IConfig::class);
		$appConfig = $this->createMock(IAppConfig::class);
		$appConfig->method('getAppValueString')->willReturnCallback(
			static fn (string $key): string => $key === 'default_url' ? $serverUrl : '',
		);

		$secret = $this->createMock(SecretService::class);
		$secret->method('getEncryptedUserValue')->willReturn('tk_test');
		$secret->method('hasToken')->willReturn(true);

		$configService = new ConfigService($config, $appConfig, new UrlValidator(), $secret);
		$client ??= $this->createMock(IClient::class);
		$clientService = $this->createMock(IClientService::class);
		$clientService->method('newClient')->willReturn($client);

		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $text): string => $text);

		return new VikunjaAPIService(
			$configService,
			$secret,
			new DateParser(),
			new UrlValidator(),
			$this->createMock(LoggerInterface::class),
			$l10n,
			$clientService,
		);
	}
}
