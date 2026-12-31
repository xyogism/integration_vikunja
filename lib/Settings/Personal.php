<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Settings;

use OCA\Vikunja\AppInfo\Application;
use OCA\Vikunja\Service\ConfigService;
use OCA\Vikunja\Service\SecretService;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\Settings\ISettings;

class Personal implements ISettings {

	public function __construct(
		private ConfigService $configService,
		private SecretService $secretService,
		private IInitialState $initialStateService,
		private ?string $userId,
	) {
	}

	#[\Override]
	public function getForm(): TemplateResponse {
		$userId = (string)$this->userId;
		$tokenSaved = $this->secretService->hasToken($userId);
		$this->initialStateService->provideInitialState('user-config', [
			'url' => $this->configService->getUserUrl($userId),
			'default_url' => $this->configService->getDefaultUrl(),
			'token' => $tokenSaved ? 'dummyToken' : '',
			'token_saved' => $tokenSaved,
			'user_name' => $this->configService->getUserName($userId),
			'user_displayname' => $this->configService->getUserDisplayName($userId),
			'search_enabled' => $this->configService->isSearchEnabled($userId),
			'link_preview_enabled' => $this->configService->isLinkPreviewEnabled($userId),
		]);
		return new TemplateResponse(Application::APP_ID, 'personalSettings');
	}

	#[\Override]
	public function getSection(): string {
		return 'connected-accounts';
	}

	#[\Override]
	public function getPriority(): int {
		return 15;
	}
}
