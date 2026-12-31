<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Service;

use Exception;
use OCA\Vikunja\AppInfo\Application;
use OCP\IConfig;
use OCP\Security\ICrypto;
use Psr\Log\LoggerInterface;

class SecretService {

	public function __construct(
		private IConfig $config,
		private ICrypto $crypto,
		private LoggerInterface $logger,
	) {
	}

	public function setEncryptedUserValue(string $userId, string $key, string $value): void {
		if ($value === '') {
			$this->config->deleteUserValue($userId, Application::APP_ID, $key);
			return;
		}
		$this->config->setUserValue($userId, Application::APP_ID, $key, $this->crypto->encrypt($value));
	}

	public function getEncryptedUserValue(string $userId, string $key): string {
		$storedValue = $this->config->getUserValue($userId, Application::APP_ID, $key);
		return $this->decryptOrDiscard($storedValue, $key, $userId);
	}

	public function hasToken(string $userId): bool {
		return $this->getEncryptedUserValue($userId, 'token') !== '';
	}

	private function decryptOrDiscard(string $storedValue, string $key, string $userId): string {
		if ($storedValue === '') {
			return '';
		}

		try {
			return $this->crypto->decrypt($storedValue);
		} catch (Exception $e) {
			$this->logger->warning('Could not decrypt the stored "' . $key . '" value, treating it as unset', [
				'exception' => $e,
				'userId' => $userId,
				'app' => Application::APP_ID,
			]);
			return '';
		}
	}
}
