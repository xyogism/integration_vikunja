<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Tests\Unit\Service;

use OCA\Vikunja\Service\SecretService;
use OCP\IConfig;
use OCP\Security\ICrypto;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class SecretServiceTest extends TestCase {

	public function testStoresEncryptedToken(): void {
		$config = $this->createMock(IConfig::class);
		$crypto = $this->createMock(ICrypto::class);
		$logger = $this->createMock(LoggerInterface::class);

		$crypto->expects($this->once())
			->method('encrypt')
			->with('tk_secret')
			->willReturn('encrypted-value');

		$config->expects($this->once())
			->method('setUserValue')
			->with('alice', 'integration_vikunja', 'token', 'encrypted-value');

		$service = new SecretService($config, $crypto, $logger);
		$service->setEncryptedUserValue('alice', 'token', 'tk_secret');
	}

	public function testEmptyValueDeletesStoredToken(): void {
		$config = $this->createMock(IConfig::class);
		$crypto = $this->createMock(ICrypto::class);
		$logger = $this->createMock(LoggerInterface::class);

		$config->expects($this->once())
			->method('deleteUserValue')
			->with('alice', 'integration_vikunja', 'token');

		$service = new SecretService($config, $crypto, $logger);
		$service->setEncryptedUserValue('alice', 'token', '');
	}

	public function testDecryptFailureIsTreatedAsUnset(): void {
		$config = $this->createMock(IConfig::class);
		$crypto = $this->createMock(ICrypto::class);
		$logger = $this->createMock(LoggerInterface::class);

		$config->method('getUserValue')->willReturn('broken');
		$crypto->method('decrypt')->willThrowException(new \Exception('bad cipher'));
		$logger->expects($this->atLeastOnce())->method('warning');

		$service = new SecretService($config, $crypto, $logger);
		$this->assertSame('', $service->getEncryptedUserValue('alice', 'token'));
		$this->assertFalse($service->hasToken('alice'));
	}
}
