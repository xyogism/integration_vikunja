<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Service;

use DateTimeImmutable;
use Exception;
use OCP\Http\Client\IClient;
use OCP\Http\Client\IClientService;
use OCP\IL10N;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Read-only client for the Vikunja HTTP API.
 *
 * All requests go through Nextcloud's IClientService so local-address
 * protections stay in force. This class never issues write methods.
 */
class VikunjaAPIService {

	private const TIMEOUT = 15;
	private const CONNECT_TIMEOUT = 10;
	private const PAGE_SIZE = 50;
	private const MAX_PAGES = 8;

	private IClient $client;

	public function __construct(
		private ConfigService $configService,
		private SecretService $secretService,
		private DateParser $dateParser,
		private UrlValidator $urlValidator,
		private LoggerInterface $logger,
		private IL10N $l10n,
		IClientService $clientService,
	) {
		$this->client = $clientService->newClient();
	}

	/**
	 * @return array{ok: bool, user_name?: string, user_displayname?: string, error?: string}
	 */
	public function probeConnection(string $userId, ?string $token = null): array {
		$baseUrl = $this->configService->getServerUrl();
		$accessToken = $token ?? $this->secretService->getEncryptedUserValue($userId, 'token');
		if ($baseUrl === '' || $accessToken === '') {
			return ['ok' => false, 'error' => $this->l10n->t('Vikunja is not configured')];
		}

		$user = $this->request($accessToken, 'user');
		if (isset($user['error'])) {
			return ['ok' => false, 'error' => (string)$user['error']];
		}

		return [
			'ok' => true,
			'user_name' => (string)($user['username'] ?? ''),
			'user_displayname' => (string)($user['name'] ?? $user['username'] ?? ''),
		];
	}

	/**
	 * @return array{overdue: list<array<string, mixed>>, due_soon: list<array<string, mixed>>, other: list<array<string, mixed>>, error?: string}
	 */
	public function getOpenTasksGrouped(string $userId, int $limit = 30): array {
		$tasks = $this->listOpenTasks($userId);
		if (isset($tasks['error'])) {
			return [
				'overdue' => [],
				'due_soon' => [],
				'other' => [],
				'error' => (string)$tasks['error'],
			];
		}

		$now = new DateTimeImmutable('now');
		$overdue = [];
		$dueSoon = [];
		$other = [];

		foreach ($tasks as $task) {
			$mapped = $this->mapTask($userId, $task);
			$due = $this->dateParser->parse(isset($task['due_date']) ? (string)$task['due_date'] : null);
			if ($this->dateParser->isOverdue($due, $now)) {
				$overdue[] = $mapped;
			} elseif ($this->dateParser->isDueSoon($due, $now)) {
				$dueSoon[] = $mapped;
			} else {
				$other[] = $mapped;
			}
		}

		return [
			'overdue' => array_slice($overdue, 0, $limit),
			'due_soon' => array_slice($dueSoon, 0, $limit),
			'other' => array_slice($other, 0, $limit),
		];
	}

	/**
	 * @return list<array<string, mixed>>|array{error: string}
	 */
	public function listOpenTasks(string $userId): array {
		return $this->paginate($userId, 'tasks', [
			'filter' => 'done = false',
			'sort_by' => 'due_date',
			'order_by' => 'asc',
		]);
	}

	/**
	 * @return list<array<string, mixed>>|array{error: string}
	 */
	public function listTasksWithDates(string $userId): array {
		$tasks = $this->paginate($userId, 'tasks', [
			'filter' => 'done = false',
		]);
		if (isset($tasks['error']) && is_string($tasks['error'])) {
			return ['error' => $tasks['error']];
		}

		$dated = [];
		foreach ($tasks as $task) {
			if (!is_array($task)) {
				continue;
			}
			if ($this->dateParser->parse(isset($task['due_date']) ? (string)$task['due_date'] : null) !== null
				|| $this->dateParser->parse(isset($task['start_date']) ? (string)$task['start_date'] : null) !== null
				|| $this->dateParser->parse(isset($task['end_date']) ? (string)$task['end_date'] : null) !== null) {
				$dated[] = $task;
			}
		}
		return $dated;
	}

	/**
	 * @return list<array<string, mixed>>
	 */
	public function searchTasks(string $userId, string $term, int $limit, int $offset): array {
		$page = intdiv(max($offset, 0), max($limit, 1)) + 1;
		$result = $this->requestForUser($userId, 'tasks', [
			'q' => $term,
			'page' => $page,
			'per_page' => $limit,
			'filter' => 'done = false',
		]);
		if (isset($result['error'])) {
			return [];
		}
		$items = $this->unwrapList($result);
		return array_map(fn (array $task): array => $this->mapTask($userId, $task), $items);
	}

	/**
	 * @return list<array<string, mixed>>
	 */
	public function searchProjects(string $userId, string $term, int $limit, int $offset): array {
		$page = intdiv(max($offset, 0), max($limit, 1)) + 1;
		$result = $this->requestForUser($userId, 'projects', [
			'q' => $term,
			'page' => $page,
			'per_page' => $limit,
		]);
		if (isset($result['error'])) {
			return [];
		}
		$items = $this->unwrapList($result);
		return array_map(fn (array $project): array => $this->mapProject($userId, $project), $items);
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public function getTask(string $userId, int $taskId): ?array {
		$result = $this->requestForUser($userId, 'tasks/' . $taskId);
		if (isset($result['error']) || !isset($result['id'])) {
			return null;
		}
		return $this->mapTask($userId, $result);
	}

	public function taskUrl(string $userId, int $taskId): string {
		return rtrim($this->configService->getServerUrl(), '/') . '/tasks/' . $taskId;
	}

	public function projectUrl(string $userId, int $projectId): string {
		return rtrim($this->configService->getServerUrl(), '/') . '/projects/' . $projectId;
	}

	/**
	 * @param array<string, mixed> $task
	 * @return array<string, mixed>
	 */
	public function mapTask(string $userId, array $task): array {
		$id = (int)($task['id'] ?? 0);
		$due = $this->dateParser->parse(isset($task['due_date']) ? (string)$task['due_date'] : null);
		$start = $this->dateParser->parse(isset($task['start_date']) ? (string)$task['start_date'] : null);
		$end = $this->dateParser->parse(isset($task['end_date']) ? (string)$task['end_date'] : null);

		return [
			'id' => $id,
			'title' => (string)($task['title'] ?? ''),
			'description' => (string)($task['description'] ?? ''),
			'done' => (bool)($task['done'] ?? false),
			'priority' => (int)($task['priority'] ?? 0),
			'project_id' => (int)($task['project_id'] ?? 0),
			'identifier' => (string)($task['identifier'] ?? ''),
			'due_date' => $due?->format(DATE_ATOM),
			'start_date' => $start?->format(DATE_ATOM),
			'end_date' => $end?->format(DATE_ATOM),
			'url' => $this->taskUrl($userId, $id),
			'hex_color' => (string)($task['hex_color'] ?? ''),
		];
	}

	/**
	 * @param array<string, mixed> $project
	 * @return array<string, mixed>
	 */
	public function mapProject(string $userId, array $project): array {
		$id = (int)($project['id'] ?? 0);
		return [
			'id' => $id,
			'title' => (string)($project['title'] ?? ''),
			'description' => (string)($project['description'] ?? ''),
			'identifier' => (string)($project['identifier'] ?? ''),
			'url' => $this->projectUrl($userId, $id),
		];
	}

	/**
	 * @param array<string, scalar> $query
	 * @return list<array<string, mixed>>|array{error: string}
	 */
	private function paginate(string $userId, string $endpoint, array $query = []): array {
		$items = [];
		for ($page = 1; $page <= self::MAX_PAGES; $page++) {
			$result = $this->requestForUser($userId, $endpoint, array_merge($query, [
				'page' => $page,
				'per_page' => self::PAGE_SIZE,
			]));
			if (isset($result['error'])) {
				return ['error' => (string)$result['error']];
			}
			$batch = $this->unwrapList($result);
			$items = array_merge($items, $batch);
			$totalPages = (int)($result['total_pages'] ?? 1);
			if ($batch === [] || $page >= $totalPages) {
				break;
			}
		}
		return $items;
	}

	/**
	 * @param array<string, mixed> $payload
	 * @return list<array<string, mixed>>
	 */
	private function unwrapList(array $payload): array {
		if (isset($payload['items']) && is_array($payload['items'])) {
			/** @var list<array<string, mixed>> $items */
			$items = array_values(array_filter($payload['items'], 'is_array'));
			return $items;
		}
		if ($payload !== [] && array_is_list($payload)) {
			$items = [];
			foreach ($payload as $item) {
				if (is_array($item)) {
					$items[] = $item;
				}
			}
			return $items;
		}
		return [];
	}

	/**
	 * @param array<string, scalar> $query
	 * @return array<string, mixed>
	 */
	private function requestForUser(string $userId, string $endpoint, array $query = []): array {
		$token = $this->secretService->getEncryptedUserValue($userId, 'token');
		if ($this->configService->getServerUrl() === '' || $token === '') {
			return ['error' => $this->l10n->t('Vikunja is not configured')];
		}
		return $this->request($token, $endpoint, $query);
	}

	/**
	 * GET a Vikunja API v2 endpoint. Write methods are intentionally absent.
	 * The request URL is always built from the admin Vikunja URL.
	 *
	 * @param array<string, scalar> $query
	 * @return array<string, mixed>
	 */
	public function request(string $token, string $endpoint, array $query = []): array {
		if (preg_match('~[#?]|\\\\|(^|/)(\.|%2e){2}(/|$)~i', $endpoint) === 1) {
			return ['error' => $this->l10n->t('Invalid Vikunja API path'), 'status' => 400];
		}

		$baseUrl = $this->configService->getServerUrl();
		if ($baseUrl === '' || $token === '') {
			return ['error' => $this->l10n->t('Vikunja is not configured'), 'status' => 400];
		}

		$url = rtrim($baseUrl, '/') . '/api/v2/' . ltrim($endpoint, '/');
		if (!$this->urlValidator->matchesEndpoint($url, $baseUrl)) {
			return ['error' => $this->l10n->t('Could not reach Vikunja'), 'status' => 400];
		}
		if ($query !== []) {
			$url .= '?' . http_build_query($query);
		}

		try {
			$response = $this->client->get($url, $this->requestOptions($url, $token));
			$status = $response->getStatusCode();
			if ($status >= 300 && $status < 400) {
				return [
					'error' => $this->l10n->t('Vikunja returned an unexpected redirect'),
					'status' => $status,
				];
			}
			$body = (string)$response->getBody();
			$decoded = json_decode($body, true);
			if ($status >= 400) {
				return [
					'error' => $this->errorMessage($status),
					'status' => $status,
				];
			}
			return is_array($decoded) ? $decoded : [];
		} catch (Exception|Throwable $e) {
			$this->logger->warning('Vikunja API request failed', [
				'endpoint' => $endpoint,
				'exception' => $e->getMessage(),
				'app' => 'integration_vikunja',
			]);
			return ['error' => $this->l10n->t('Could not reach Vikunja')];
		}
	}

	/**
	 * Local-address access is granted only for an https request whose host and
	 * port match the admin Vikunja URL. Redirects stay disabled because
	 * Nextcloud skips its redirect and DNS checks once local access is allowed.
	 *
	 * @return array<string, mixed>
	 */
	public function requestOptions(string $requestUrl, string $token): array {
		$configured = $this->configService->getServerUrl();
		$allowLocal = $configured !== ''
			&& str_starts_with(strtolower($requestUrl), 'https://')
			&& $this->urlValidator->matchesEndpoint($requestUrl, $configured);

		return [
			'timeout' => self::TIMEOUT,
			'connect_timeout' => self::CONNECT_TIMEOUT,
			'allow_redirects' => false,
			'headers' => [
				'Accept' => 'application/json',
				'Authorization' => 'Bearer ' . $token,
				'User-Agent' => 'Nextcloud Vikunja integration',
			],
			'nextcloud' => [
				'allow_local_address' => $allowLocal,
			],
		];
	}

	private function errorMessage(int $status): string {
		if ($status === 401 || $status === 403) {
			return $this->l10n->t('Vikunja rejected the API token');
		}
		return $this->l10n->t('Vikunja returned an error');
	}
}
