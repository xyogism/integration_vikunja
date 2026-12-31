<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Reference;

use OCA\Vikunja\Service\ConfigService;
use OCA\Vikunja\Service\DateParser;
use OCA\Vikunja\Service\UrlValidator;
use OCA\Vikunja\Service\VikunjaAPIService;
use OCP\Collaboration\Reference\ADiscoverableReferenceProvider;
use OCP\Collaboration\Reference\IReference;
use OCP\Collaboration\Reference\Reference;
use OCP\IL10N;
use OCP\IURLGenerator;

class VikunjaTaskReferenceProvider extends ADiscoverableReferenceProvider {

	public function __construct(
		private ConfigService $configService,
		private VikunjaAPIService $vikunjaAPIService,
		private IL10N $l10n,
		private IURLGenerator $urlGenerator,
		private DateParser $dateParser,
		private UrlValidator $urlValidator,
		private ?string $userId,
	) {
	}

	#[\Override]
	public function getId(): string {
		return 'vikunja-task';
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
	public function getIconUrl(): string {
		return $this->urlGenerator->getAbsoluteURL(
			$this->urlGenerator->imagePath('integration_vikunja', 'app-dark.svg')
		);
	}

	#[\Override]
	public function matchReference(string $referenceText): bool {
		if ($this->userId === null || !$this->configService->isConnected($this->userId)) {
			return false;
		}
		if (!$this->configService->isLinkPreviewEnabled($this->userId)) {
			return false;
		}
		return $this->extractTaskId($referenceText) !== null;
	}

	#[\Override]
	public function resolveReference(string $referenceText): ?IReference {
		if (!$this->matchReference($referenceText) || $this->userId === null) {
			return null;
		}
		$taskId = $this->extractTaskId($referenceText);
		if ($taskId === null) {
			return null;
		}

		$task = $this->vikunjaAPIService->getTask($this->userId, $taskId);
		$reference = new Reference($referenceText);
		if ($task === null) {
			$reference->setTitle($this->l10n->t('Vikunja task'));
			$reference->setDescription($this->l10n->t('Could not load this Vikunja task'));
			return $reference;
		}

		$title = (string)$task['title'];
		$reference->setTitle($title !== '' ? $title : $this->l10n->t('Vikunja task'));
		$description = trim(strip_tags((string)$task['description']));
		$dueDate = $this->dateParser->parse(isset($task['due_date']) ? (string)$task['due_date'] : null);
		if ($dueDate !== null) {
			$due = $this->l10n->t('Due %s', [$this->l10n->l('date', $dueDate)]);
			$description = $description === '' ? $due : $due . ' — ' . $description;
		}
		$reference->setDescription($description);
		$reference->setImageUrl($this->getIconUrl());
		$reference->setRichObject('integration_vikunja_task', [
			'id' => $task['id'],
			'title' => $title,
			'url' => $task['url'],
			'due_date' => $task['due_date'],
		]);
		return $reference;
	}

	private function extractTaskId(string $referenceText): ?int {
		if ($this->userId === null) {
			return null;
		}
		$base = $this->configService->getServerUrl();
		if ($base === '' || !$this->urlValidator->matchesEndpoint($referenceText, $base)) {
			return null;
		}

		$path = parse_url($referenceText, PHP_URL_PATH);
		$basePath = parse_url($base, PHP_URL_PATH);
		if (!is_string($path)) {
			return null;
		}
		$prefix = (is_string($basePath) ? rtrim($basePath, '/') : '') . '/tasks/';
		if (!str_starts_with($path, $prefix)) {
			return null;
		}
		$taskId = substr($path, strlen($prefix));
		if (preg_match('/^[1-9][0-9]*$/', $taskId) !== 1) {
			return null;
		}
		return (int)$taskId;
	}

	#[\Override]
	public function getCachePrefix(string $referenceId): string {
		return $referenceId;
	}

	#[\Override]
	public function getCacheKey(string $referenceId): ?string {
		return $this->userId;
	}
}
