<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Service;

use OCA\Vikunja\AppInfo\Application;
use OCP\AppFramework\Services\IAppConfig;
use OCP\IConfig;

class ConfigService {

	public function __construct(
		private IConfig $config,
		private IAppConfig $appConfig,
		private UrlValidator $urlValidator,
		private SecretService $secretService,
	) {
	}

	public function getServerUrl(): string {
		$stored = $this->appConfig->getAppValueString('default_url');
		return $this->urlValidator->normalize($stored) ?? '';
	}

	public function getServerHost(): string {
		$url = $this->getServerUrl();
		if ($url === '') {
			return '';
		}
		return $this->urlValidator->host($url) ?? '';
	}

	public function getServerPort(): int {
		$url = $this->getServerUrl();
		if ($url === '') {
			return 443;
		}
		return $this->urlValidator->port($url) ?? 443;
	}

	public function setServerUrl(string $url): bool {
		if (trim($url) === '') {
			$this->appConfig->setAppValueString('default_url', '');
			$this->appConfig->setAppValueString('default_host', '');
			$this->appConfig->setAppValueString('default_port', '');
			return true;
		}
		$normalized = $this->urlValidator->normalize($url);
		$host = $normalized !== null ? $this->urlValidator->host($normalized) : null;
		$port = $normalized !== null ? $this->urlValidator->port($normalized) : null;
		if ($normalized === null || $host === null || $port === null) {
			return false;
		}
		$this->appConfig->setAppValueString('default_url', $normalized);
		$this->appConfig->setAppValueString('default_host', $host);
		$this->appConfig->setAppValueString('default_port', (string)$port);
		return true;
	}

	public function isConnected(string $userId): bool {
		return $this->getServerUrl() !== '' && $this->secretService->hasToken($userId);
	}

	public function isSearchEnabled(string $userId): bool {
		return $this->config->getUserValue($userId, Application::APP_ID, 'search_enabled', '0') === '1';
	}

	public function isLinkPreviewEnabled(string $userId): bool {
		return $this->config->getUserValue($userId, Application::APP_ID, 'link_preview_enabled', '1') === '1';
	}

	public function getUserName(string $userId): string {
		return $this->config->getUserValue($userId, Application::APP_ID, 'user_name');
	}

	public function getUserDisplayName(string $userId): string {
		return $this->config->getUserValue($userId, Application::APP_ID, 'user_displayname');
	}

	public function setConnectedUser(string $userId, string $userName, string $displayName): void {
		$this->config->setUserValue($userId, Application::APP_ID, 'user_name', $userName);
		$this->config->setUserValue($userId, Application::APP_ID, 'user_displayname', $displayName);
	}

	public function clearConnection(string $userId): void {
		$this->secretService->setEncryptedUserValue($userId, 'token', '');
		$this->config->deleteUserValue($userId, Application::APP_ID, 'user_name');
		$this->config->deleteUserValue($userId, Application::APP_ID, 'user_displayname');
	}

	public function deleteUserConfig(string $userId): void {
		foreach (['url', 'token', 'search_enabled', 'link_preview_enabled', 'user_name', 'user_displayname'] as $key) {
			$this->config->deleteUserValue($userId, Application::APP_ID, $key);
		}
	}

	public function deleteAllConfig(): void {
		$this->config->deleteAppFromAllUsers(Application::APP_ID);
		$this->appConfig->deleteAppValues();
	}
}
