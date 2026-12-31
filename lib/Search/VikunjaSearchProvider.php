<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Search;

use OCA\Vikunja\AppInfo\Application;
use OCA\Vikunja\Service\ConfigService;
use OCA\Vikunja\Service\DateParser;
use OCA\Vikunja\Service\VikunjaAPIService;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\Search\IExternalProvider;
use OCP\Search\IProvider;
use OCP\Search\ISearchQuery;
use OCP\Search\SearchResult;
use OCP\Search\SearchResultEntry;

class VikunjaSearchProvider implements IProvider, IExternalProvider {

	public function __construct(
		private IL10N $l10n,
		private IURLGenerator $urlGenerator,
		private ConfigService $configService,
		private VikunjaAPIService $vikunjaAPIService,
		private DateParser $dateParser,
	) {
	}

	#[\Override]
	public function getId(): string {
		return 'vikunja-search';
	}

	#[\Override]
	public function getName(): string {
		return $this->l10n->t('Vikunja');
	}

	#[\Override]
	public function getOrder(string $route, array $routeParameters): int {
		if (str_starts_with($route, Application::APP_ID . '.')) {
			return -1;
		}
		return 25;
	}

	#[\Override]
	public function search(IUser $user, ISearchQuery $query): SearchResult {
		$userId = $user->getUID();
		if (!$this->configService->isConnected($userId) || !$this->configService->isSearchEnabled($userId)) {
			return SearchResult::complete($this->getName(), []);
		}

		$term = $query->getTerm();
		$limit = $query->getLimit();
		$offset = $query->getCursor() !== null ? (int)$query->getCursor() : 0;

		$tasks = $this->vikunjaAPIService->searchTasks($userId, $term, $limit, $offset);
		$projects = $offset === 0 ? $this->vikunjaAPIService->searchProjects($userId, $term, $limit, 0) : [];

		$icon = $this->urlGenerator->imagePath(Application::APP_ID, 'app.svg');
		$entries = [];

		foreach ($projects as $project) {
			$entries[] = new SearchResultEntry(
				$icon,
				(string)$project['title'],
				$this->l10n->t('Project'),
				(string)$project['url'],
			);
		}

		foreach ($tasks as $task) {
			$subline = $this->l10n->t('Task');
			$due = $this->dateParser->parse(isset($task['due_date']) ? (string)$task['due_date'] : null);
			if ($due !== null) {
				$subline .= ' · ' . $this->l10n->t('Due %s', [$this->l10n->l('date', $due)]);
			}
			$entries[] = new SearchResultEntry(
				$icon,
				(string)$task['title'],
				$subline,
				(string)$task['url'],
			);
		}

		return SearchResult::paginated(
			$this->getName(),
			$entries,
			$offset + $limit,
		);
	}

	#[\Override]
	public function isExternalProvider(): bool {
		return true;
	}
}
