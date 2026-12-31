<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Dashboard;

use OCA\Vikunja\AppInfo\Application;
use OCA\Vikunja\Service\ConfigService;
use OCP\AppFramework\Services\IInitialState;
use OCP\Dashboard\IIconWidget;
use OCP\Dashboard\IWidget;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\Util;

class VikunjaWidget implements IWidget, IIconWidget {

	public function __construct(
		private IL10N $l10n,
		private IURLGenerator $urlGenerator,
		private IInitialState $initialStateService,
		private ConfigService $configService,
		private ?string $userId,
	) {
	}

	#[\Override]
	public function getId(): string {
		return 'vikunja_tasks';
	}

	#[\Override]
	public function getTitle(): string {
		return $this->l10n->t('Vikunja tasks');
	}

	#[\Override]
	public function getOrder(): int {
		return 20;
	}

	#[\Override]
	public function getIconClass(): string {
		return 'icon-vikunja';
	}

	#[\Override]
	public function getIconUrl(): string {
		return $this->urlGenerator->getAbsoluteURL(
			$this->urlGenerator->imagePath(Application::APP_ID, 'app-dark.svg')
		);
	}

	#[\Override]
	public function getUrl(): ?string {
		if ($this->userId === null) {
			return $this->urlGenerator->linkToRouteAbsolute('settings.PersonalSettings.index', ['section' => 'connected-accounts']);
		}
		$url = $this->configService->getUserUrl($this->userId);
		if ($url !== '') {
			return $url;
		}
		return $this->urlGenerator->linkToRouteAbsolute('settings.PersonalSettings.index', ['section' => 'connected-accounts']);
	}

	#[\Override]
	public function load(): void {
		$connected = $this->userId !== null && $this->configService->isConnected($this->userId);
		$this->initialStateService->provideInitialState('dashboard-config', [
			'connected' => $connected,
			'vikunja_url' => $this->userId !== null ? $this->configService->getUserUrl($this->userId) : '',
			'settings_url' => $this->urlGenerator->linkToRoute('settings.PersonalSettings.index', ['section' => 'connected-accounts']),
		]);
		Util::addScript(Application::APP_ID, Application::APP_ID . '-dashboard');
		Util::addStyle(Application::APP_ID, 'dashboard');
	}
}
