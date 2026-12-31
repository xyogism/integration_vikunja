<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Tests\Unit\Migration;

use OCA\Vikunja\Migration\UninstallDropConfig;
use OCA\Vikunja\Service\ConfigService;
use OCP\Migration\IOutput;
use PHPUnit\Framework\TestCase;

class UninstallDropConfigTest extends TestCase {

	public function testDeletesUserPrefsAndAdminUrl(): void {
		$config = $this->createMock(ConfigService::class);
		$config->expects($this->once())->method('deleteAllConfig');

		$output = $this->createMock(IOutput::class);
		$output->expects($this->once())->method('info');

		$step = new UninstallDropConfig($config);
		$step->run($output);
		$this->assertSame('Remove stored Vikunja tokens and settings', $step->getName());
	}
}
