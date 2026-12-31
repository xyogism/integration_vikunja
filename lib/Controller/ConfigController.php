<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Controller;

use OCA\Vikunja\AppInfo\Application;
use OCA\Vikunja\Service\ConfigService;
use OCA\Vikunja\Service\SecretService;
use OCA\Vikunja\Service\UrlValidator;
use OCA\Vikunja\Service\VikunjaAPIService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\IConfig;
use OCP\IRequest;

class ConfigController extends Controller {

	private const USER_KEYS = ['url', 'token', 'search_enabled', 'link_preview_enabled'];
	private const ADMIN_KEYS = ['default_url'];

	public function __construct(
		string $appName,
		IRequest $request,
		private IConfig $config,
		private ConfigService $configService,
		private SecretService $secretService,
		private VikunjaAPIService $vikunjaAPIService,
		private UrlValidator $urlValidator,
		private ?string $userId,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * @param array<string, mixed> $values
	 */
	#[NoAdminRequired]
	public function setConfig(array $values): DataResponse {
		if ($this->userId === null) {
			return new DataResponse(['error' => 'Not authenticated'], Http::STATUS_UNAUTHORIZED);
		}

		foreach ($values as $key => $value) {
			if (!in_array($key, self::USER_KEYS, true) || !is_string($value)) {
				return new DataResponse(['error' => 'Invalid setting'], Http::STATUS_BAD_REQUEST);
			}
		}

		if (isset($values['url'])) {
			if (!$this->configService->setUserUrl($this->userId, $values['url'])) {
				return new DataResponse(['error' => 'Invalid Vikunja URL'], Http::STATUS_BAD_REQUEST);
			}
		}

		if (isset($values['search_enabled'])) {
			$this->config->setUserValue($this->userId, Application::APP_ID, 'search_enabled', $values['search_enabled'] === '1' ? '1' : '0');
		}
		if (isset($values['link_preview_enabled'])) {
			$this->config->setUserValue($this->userId, Application::APP_ID, 'link_preview_enabled', $values['link_preview_enabled'] === '1' ? '1' : '0');
		}

		$result = [
			'url' => $this->configService->getUserUrl($this->userId),
			'token_saved' => $this->secretService->hasToken($this->userId),
			'user_name' => $this->configService->getUserName($this->userId),
			'user_displayname' => $this->configService->getUserDisplayName($this->userId),
		];

		if (isset($values['token'])) {
			$token = trim($values['token']);
			if ($token === '' || $token === 'dummyToken') {
				if ($token === '') {
					$this->configService->clearConnection($this->userId);
					$result['token_saved'] = false;
					$result['user_name'] = '';
					$result['user_displayname'] = '';
				}
			} else {
				$url = $this->configService->getUserUrl($this->userId);
				if ($url === '' || $this->urlValidator->normalize($url) === null) {
					return new DataResponse(['error' => 'Set a valid Vikunja URL before saving a token'], Http::STATUS_BAD_REQUEST);
				}
				$probe = $this->vikunjaAPIService->probeConnection($this->userId, $url, $token);
				if (!($probe['ok'] ?? false)) {
					return new DataResponse(['error' => $probe['error'] ?? 'Could not connect to Vikunja'], Http::STATUS_BAD_REQUEST);
				}
				$this->secretService->setEncryptedUserValue($this->userId, 'token', $token);
				$this->configService->setConnectedUser(
					$this->userId,
					(string)($probe['user_name'] ?? ''),
					(string)($probe['user_displayname'] ?? ''),
				);
				$result['token_saved'] = true;
				$result['user_name'] = (string)($probe['user_name'] ?? '');
				$result['user_displayname'] = (string)($probe['user_displayname'] ?? '');
			}
		}

		return new DataResponse($result);
	}

	/**
	 * @param array<string, mixed> $values
	 */
	public function setAdminConfig(array $values): DataResponse {
		foreach ($values as $key => $value) {
			if (!in_array($key, self::ADMIN_KEYS, true) || !is_string($value)) {
				return new DataResponse(['error' => 'Invalid setting'], Http::STATUS_BAD_REQUEST);
			}
		}
		if (isset($values['default_url']) && !$this->configService->setDefaultUrl($values['default_url'])) {
			return new DataResponse(['error' => 'Invalid Vikunja URL'], Http::STATUS_BAD_REQUEST);
		}
		return new DataResponse([
			'default_url' => $this->configService->getDefaultUrl(),
		]);
	}
}
