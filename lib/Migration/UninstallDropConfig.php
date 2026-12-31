<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Migration;

use OCA\Vikunja\Service\ConfigService;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;

class UninstallDropConfig implements IRepairStep {

	public function __construct(
		private ConfigService $configService,
	) {
	}

	#[\Override]
	public function getName(): string {
		return 'Remove stored Vikunja tokens and settings';
	}

	#[\Override]
	public function run(IOutput $output): void {
		$this->configService->deleteAllConfig();
		$output->info('Removed Vikunja tokens and settings');
	}
}
