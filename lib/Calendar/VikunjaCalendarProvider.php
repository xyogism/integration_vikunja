<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Calendar;

use OCA\Vikunja\Service\ConfigService;
use OCA\Vikunja\Service\VikunjaAPIService;
use OCP\Calendar\ICalendarProvider;
use OCP\IL10N;
use OCP\IUserManager;
use OCP\IUserSession;

class VikunjaCalendarProvider implements ICalendarProvider {

	public function __construct(
		private IUserManager $userManager,
		private IUserSession $userSession,
		private ConfigService $configService,
		private VikunjaAPIService $vikunjaAPIService,
		private CalendarEventMapper $mapper,
		private IL10N $l10n,
	) {
	}

	/**
	 * @param array<array-key, string> $calendarUris
	 * @return list<VikunjaCalendar>
	 */
	#[\Override]
	public function getCalendars(string $principalUri, array $calendarUris = []): array {
		$parts = explode('/', $principalUri, 3);
		if (count($parts) < 3 || $parts[0] !== 'principals' || $parts[1] !== 'users') {
			return [];
		}

		$user = $this->userManager->get($parts[2]);
		if ($user === null) {
			return [];
		}

		$current = $this->userSession->getUser();
		if ($current === null || $current->getUID() !== $user->getUID()) {
			return [];
		}

		if (!$this->configService->isConnected($user->getUID())) {
			return [];
		}

		if ($calendarUris !== [] && !in_array(VikunjaCalendar::URI, $calendarUris, true)) {
			return [];
		}

		return [
			new VikunjaCalendar(
				$user->getUID(),
				$this->vikunjaAPIService,
				$this->mapper,
				$this->l10n,
			),
		];
	}
}
