<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Tests\Unit\Controller;

use OCA\Vikunja\Controller\ConfigController;
use OCA\Vikunja\Service\ConfigService;
use OCA\Vikunja\Service\SecretService;
use OCA\Vikunja\Service\VikunjaAPIService;
use OCP\AppFramework\Http;
use OCP\IConfig;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

class ConfigControllerTest extends TestCase {

	public function testRejectsUnknownUserKeys(): void {
		$controller = $this->controller();
		$response = $controller->setConfig(['admin' => '1']);
		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
	}

	public function testRejectsPerUserUrl(): void {
		$controller = $this->controller();
		$response = $controller->setConfig(['url' => 'https://evil.example']);
		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
		$this->assertSame('invalid_setting', $response->getData()['error']);
	}

	public function testAdminRejectsHttpUrl(): void {
		$configService = $this->createMock(ConfigService::class);
		$configService->method('setServerUrl')->willReturn(false);
		$controller = $this->controller($configService);
		$response = $controller->setAdminConfig(['default_url' => 'http://vikunja.example.com']);
		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
		$this->assertSame('invalid_url', $response->getData()['error']);
	}

	public function testDoesNotReturnRawTokenOrRemoteError(): void {
		$configService = $this->createMock(ConfigService::class);
		$configService->method('getServerUrl')->willReturn('https://vikunja.example.com');
		$configService->method('getUserName')->willReturn('alice');
		$configService->method('getUserDisplayName')->willReturn('Alice');

		$secret = $this->createMock(SecretService::class);
		$secret->method('hasToken')->willReturn(true);

		$api = $this->createMock(VikunjaAPIService::class);
		$api->method('probeConnection')->willReturn([
			'ok' => true,
			'user_name' => 'alice',
			'user_displayname' => 'Alice',
		]);

		$controller = $this->controller($configService, $secret, $api);
		$response = $controller->setConfig([
			'token' => 'tk_secret',
		]);
		$data = $response->getData();
		$this->assertIsArray($data);
		$this->assertArrayNotHasKey('token', $data);
		$this->assertTrue($data['token_saved']);

		$failingApi = $this->createMock(VikunjaAPIService::class);
		$failingApi->method('probeConnection')->willReturn([
			'ok' => false,
			'error' => 'secret-remote-detail',
		]);
		$failed = $this->controller($configService, $secret, $failingApi)->setConfig([
			'token' => 'tk_secret',
		]);
		$this->assertSame(Http::STATUS_BAD_REQUEST, $failed->getStatus());
		$this->assertSame('connection_failed', $failed->getData()['error']);
	}

	private function controller(
		?ConfigService $configService = null,
		?SecretService $secret = null,
		?VikunjaAPIService $api = null,
	): ConfigController {
		return new ConfigController(
			'integration_vikunja',
			$this->createMock(IRequest::class),
			$this->createMock(IConfig::class),
			$configService ?? $this->createMock(ConfigService::class),
			$secret ?? $this->createMock(SecretService::class),
			$api ?? $this->createMock(VikunjaAPIService::class),
			'alice',
		);
	}
}
