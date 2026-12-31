<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\AppInfo;

use OCA\Vikunja\Calendar\VikunjaCalendarProvider;
use OCA\Vikunja\Dashboard\VikunjaWidget;
use OCA\Vikunja\Listener\UserDeletedListener;
use OCA\Vikunja\Reference\VikunjaTaskReferenceProvider;
use OCA\Vikunja\Search\VikunjaSearchProvider;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\User\Events\UserDeletedEvent;

class Application extends App implements IBootstrap {

	public const APP_ID = 'integration_vikunja';

	public function __construct(array $urlParams = []) {
		parent::__construct(self::APP_ID, $urlParams);
	}

	#[\Override]
	public function register(IRegistrationContext $context): void {
		$context->registerDashboardWidget(VikunjaWidget::class);
		$context->registerSearchProvider(VikunjaSearchProvider::class);
		$context->registerCalendarProvider(VikunjaCalendarProvider::class);
		$context->registerReferenceProvider(VikunjaTaskReferenceProvider::class);
		$context->registerEventListener(UserDeletedEvent::class, UserDeletedListener::class);
	}

	#[\Override]
	public function boot(IBootContext $context): void {
	}
}
