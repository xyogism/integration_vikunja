<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Settings;

use OCA\Vikunja\AppInfo\Application;
use OCA\Vikunja\Service\ConfigService;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\Settings\ISettings;

class Admin implements ISettings {

	public function __construct(
		private ConfigService $configService,
		private IInitialState $initialStateService,
	) {
	}

	#[\Override]
	public function getForm(): TemplateResponse {
		$this->initialStateService->provideInitialState('admin-config', [
			'default_url' => $this->configService->getDefaultUrl(),
		]);
		return new TemplateResponse(Application::APP_ID, 'adminSettings');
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
