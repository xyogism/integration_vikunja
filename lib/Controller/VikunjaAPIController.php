<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Controller;

use OCA\Vikunja\Service\ConfigService;
use OCA\Vikunja\Service\VikunjaAPIService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;

class VikunjaAPIController extends Controller {

	public function __construct(
		string $appName,
		IRequest $request,
		private ConfigService $configService,
		private VikunjaAPIService $vikunjaAPIService,
		private ?string $userId,
	) {
		parent::__construct($appName, $request);
	}

	#[NoAdminRequired]
	public function getTasks(): DataResponse {
		if ($this->userId === null || !$this->configService->isConnected($this->userId)) {
			return new DataResponse(['error' => 'not_connected'], Http::STATUS_BAD_REQUEST);
		}

		$grouped = $this->vikunjaAPIService->getOpenTasksGrouped($this->userId);
		if (isset($grouped['error'])) {
			return new DataResponse(['error' => $grouped['error']], Http::STATUS_BAD_GATEWAY);
		}

		return new DataResponse($grouped);
	}

	#[NoAdminRequired]
	public function getStatus(): DataResponse {
		if ($this->userId === null) {
			return new DataResponse(['connected' => false], Http::STATUS_UNAUTHORIZED);
		}

		return new DataResponse([
			'connected' => $this->configService->isConnected($this->userId),
			'url' => $this->configService->getUserUrl($this->userId),
			'user_name' => $this->configService->getUserName($this->userId),
			'user_displayname' => $this->configService->getUserDisplayName($this->userId),
		]);
	}
}
