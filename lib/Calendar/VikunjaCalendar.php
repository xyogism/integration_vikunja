<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Calendar;

use DateTimeInterface;
use OCA\Vikunja\Service\VikunjaAPIService;
use OCP\Calendar\ICalendar;
use OCP\Constants;
use OCP\IL10N;
use Sabre\VObject\Component;
use Sabre\VObject\Component\VCalendar;

class VikunjaCalendar implements ICalendar {

	public const URI = 'vikunja-tasks';

	/** @var list<array<string, mixed>>|null */
	private ?array $cachedRows = null;

	public function __construct(
		private string $userId,
		private VikunjaAPIService $vikunjaAPIService,
		private CalendarEventMapper $mapper,
		private IL10N $l10n,
	) {
	}

	#[\Override]
	public function getKey(): string {
		return $this->userId . '-' . self::URI;
	}

	#[\Override]
	public function getUri(): string {
		return self::URI;
	}

	#[\Override]
	public function getDisplayName(): ?string {
		return $this->l10n->t('Vikunja tasks');
	}

	#[\Override]
	public function getDisplayColor(): ?string {
		return '#1973e8';
	}

	#[\Override]
	public function getPermissions(): int {
		return Constants::PERMISSION_READ;
	}

	#[\Override]
	public function isDeleted(): bool {
		return false;
	}

	/**
	 * @param array<string, mixed> $options
	 * @return list<array<string, mixed>|Component>
	 */
	#[\Override]
	public function search(string $pattern, array $searchProperties = [], array $options = [], ?int $limit = null, ?int $offset = null): array {
		$rows = $this->rows();

		if ($this->wantsComponents($pattern, $searchProperties, $options)) {
			return $this->toComponents($rows, $pattern, $searchProperties);
		}

		$filtered = [];
		foreach ($rows as $row) {
			if (!$this->matchesPattern($row, $pattern, $searchProperties)) {
				continue;
			}
			if (!$this->matchesOptions($row, $options)) {
				continue;
			}
			$filtered[] = $row;
		}

		if ($offset !== null) {
			$filtered = array_slice($filtered, $offset);
		}
		if ($limit !== null) {
			$filtered = array_slice($filtered, 0, $limit);
		}

		return $filtered;
	}

	/**
	 * @return list<array<string, mixed>>
	 */
	private function rows(): array {
		if ($this->cachedRows !== null) {
			return $this->cachedRows;
		}

		$tasks = $this->vikunjaAPIService->listTasksWithDates($this->userId);
		if (isset($tasks['error'])) {
			$this->cachedRows = [];
			return [];
		}

		$rows = [];
		foreach ($tasks as $task) {
			$mapped = $this->vikunjaAPIService->mapTask($this->userId, $task);
			$row = $this->mapper->toSearchRow($mapped, $this->getKey());
			if ($row !== null) {
				$rows[] = $row;
			}
		}

		usort($rows, function (array $a, array $b): int {
			$aStart = $a['objects'][0]['DTSTART'][0] ?? null;
			$bStart = $b['objects'][0]['DTSTART'][0] ?? null;
			$aTs = $aStart instanceof \DateTimeInterface ? $aStart->getTimestamp() : 0;
			$bTs = $bStart instanceof \DateTimeInterface ? $bStart->getTimestamp() : 0;
			return $aTs <=> $bTs;
		});

		$this->cachedRows = $rows;
		return $rows;
	}

	/**
	 * @param array<int, string> $searchProperties
	 * @param array<string, mixed> $options
	 */
	private function wantsComponents(string $pattern, array $searchProperties, array $options): bool {
		if ($options !== []) {
			return false;
		}
		if ($searchProperties === []) {
			return $pattern === '';
		}
		return $searchProperties === ['UID'] || $searchProperties === ['X-FILENAME'];
	}

	/**
	 * @param list<array<string, mixed>> $rows
	 * @param array<int, string> $searchProperties
	 * @return list<Component>
	 */
	private function toComponents(array $rows, string $pattern, array $searchProperties): array {
		$components = [];
		foreach ($rows as $row) {
			$vevent = $row['objects'][0] ?? null;
			if (!is_array($vevent)) {
				continue;
			}
			$uid = (string)($vevent['UID'][0] ?? '');
			if ($pattern !== '') {
				$uidMatch = in_array('UID', $searchProperties, true) && $uid === $pattern;
				$fileMatch = in_array('X-FILENAME', $searchProperties, true) && ($uid . '.ics') === $pattern;
				if (!$uidMatch && !$fileMatch) {
					continue;
				}
			}
			$components[] = $this->buildComponent($vevent);
		}
		return $components;
	}

	/**
	 * @param array<string, mixed> $vevent
	 */
	private function buildComponent(array $vevent): Component {
		$document = new VCalendar();
		$component = new KeyedVEvent($document, 'VEVENT', [], false);
		foreach ($vevent as $name => $entry) {
			if (!is_array($entry)) {
				continue;
			}
			$value = $entry[0];
			if ($value instanceof \DateTimeInterface) {
				$value = $this->mapper->formatUtc($value);
			}
			$component->add((string)$name, $value, is_array($entry[1] ?? null) ? $entry[1] : []);
		}
		return $component;
	}

	/**
	 * @param array<string, mixed> $row
	 * @param array<int, string> $searchProperties
	 */
	private function matchesPattern(array $row, string $pattern, array $searchProperties): bool {
		if ($pattern === '') {
			return true;
		}
		$vevent = $row['objects'][0] ?? [];
		if (!is_array($vevent)) {
			return false;
		}
		$haystacks = [];
		$properties = $searchProperties === [] ? ['SUMMARY', 'DESCRIPTION'] : $searchProperties;
		foreach ($properties as $property) {
			if ($property === 'UID') {
				$haystacks[] = (string)($vevent['UID'][0] ?? '');
			} elseif ($property === 'X-FILENAME') {
				$haystacks[] = (string)($vevent['UID'][0] ?? '') . '.ics';
			} elseif (isset($vevent[$property][0])) {
				$haystacks[] = (string)$vevent[$property][0];
			}
		}
		foreach ($haystacks as $haystack) {
			if (stripos($haystack, $pattern) !== false) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @param array<string, mixed> $row
	 * @param array<string, mixed> $options
	 */
	private function matchesOptions(array $row, array $options): bool {
		if (isset($options['uid']) && is_string($options['uid'])) {
			if (($row['uid'] ?? '') !== $options['uid']) {
				return false;
			}
		}
		if (isset($options['types']) && is_array($options['types']) && $options['types'] !== []) {
			if (!in_array('VEVENT', $options['types'], true)) {
				return false;
			}
		}
		if (!isset($options['timerange']) || !is_array($options['timerange'])) {
			return true;
		}

		$eventStart = $row['objects'][0]['DTSTART'][0] ?? null;
		$eventEnd = $row['objects'][0]['DTEND'][0] ?? $eventStart;
		if (!$eventStart instanceof DateTimeInterface) {
			return false;
		}
		if (!$eventEnd instanceof DateTimeInterface) {
			$eventEnd = $eventStart;
		}

		$rangeStart = $options['timerange']['start'] ?? null;
		$rangeEnd = $options['timerange']['end'] ?? null;
		if ($rangeStart instanceof DateTimeInterface && $eventEnd < $rangeStart) {
			return false;
		}
		if ($rangeEnd instanceof DateTimeInterface && $eventStart > $rangeEnd) {
			return false;
		}
		return true;
	}
}
