<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Tests\Unit\Reference;

use OCA\Vikunja\Reference\VikunjaTaskReferenceProvider;
use OCA\Vikunja\Service\ConfigService;
use OCA\Vikunja\Service\DateParser;
use OCA\Vikunja\Service\UrlValidator;
use OCA\Vikunja\Service\VikunjaAPIService;
use OCP\IL10N;
use OCP\IURLGenerator;
use PHPUnit\Framework\TestCase;

class VikunjaTaskReferenceProviderTest extends TestCase {

	public function testMatchesOnlyTheConfiguredHostAndFetchesByTaskId(): void {
		$config = $this->createMock(ConfigService::class);
		$config->method('isConnected')->willReturn(true);
		$config->method('isLinkPreviewEnabled')->willReturn(true);
		$config->method('getServerUrl')->willReturn('https://vikunja.example.com');

		$api = $this->createMock(VikunjaAPIService::class);
		$api->expects($this->once())
			->method('getTask')
			->with('alice', 42)
			->willReturn([
				'id' => 42,
				'title' => 'Write notes',
				'description' => '',
				'url' => 'https://vikunja.example.com/tasks/42',
				'due_date' => null,
			]);

		$provider = $this->provider($config, $api);
		$this->assertTrue($provider->matchReference('https://vikunja.example.com/tasks/42'));
		$this->assertFalse($provider->matchReference('https://evil.example/tasks/42'));
		$this->assertFalse($provider->matchReference('https://vikunja.example.com:8443/tasks/42'));

		$reference = $provider->resolveReference('https://vikunja.example.com/tasks/42?from=chat');
		$this->assertNotNull($reference);
	}

	private function provider(ConfigService $config, VikunjaAPIService $api): VikunjaTaskReferenceProvider {
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $text): string => $text);
		$url = $this->createMock(IURLGenerator::class);
		$url->method('imagePath')->willReturn('/apps/integration_vikunja/img/app-dark.svg');
		$url->method('getAbsoluteURL')->willReturnArgument(0);

		return new VikunjaTaskReferenceProvider(
			$config,
			$api,
			$l10n,
			$url,
			new DateParser(),
			new UrlValidator(),
			'alice',
		);
	}
}
