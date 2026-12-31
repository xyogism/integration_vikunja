<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Calendar;

use DateTimeImmutable;
use DateTimeInterface;
use OCA\Vikunja\Service\DateParser;

class CalendarEventMapper {

	public function __construct(
		private DateParser $dateParser,
	) {
	}

	/**
	 * @param array<string, mixed> $task
	 * @return array<string, mixed>|null
	 */
	public function toSearchRow(array $task, string $calendarKey): ?array {
		$vevent = $this->toVEventProperties($task);
		if ($vevent === null) {
			return null;
		}

		$uid = (string)$vevent['UID'][0];
		return [
			'id' => $uid,
			'uid' => $uid,
			'uri' => $uid . '.ics',
			'type' => 'VEVENT',
			'calendar-key' => $calendarKey,
			'calendar-uri' => $calendarKey,
			'objects' => [$vevent],
		];
	}

	/**
	 * @param array<string, mixed> $task
	 * @return array<string, array{0: mixed, 1: array<string, string>}>|null
	 */
	public function toVEventProperties(array $task): ?array {
		$start = $this->dateParser->parse(isset($task['start_date']) ? (string)$task['start_date'] : null);
		$end = $this->dateParser->parse(isset($task['end_date']) ? (string)$task['end_date'] : null);
		$due = $this->dateParser->parse(isset($task['due_date']) ? (string)$task['due_date'] : null);

		$dtStart = $start ?? $due ?? $end;
		if ($dtStart === null) {
			return null;
		}

		$dtEnd = $end ?? $due;
		if ($dtEnd === null || $dtEnd <= $dtStart) {
			$dtEnd = $dtStart->modify('+1 hour');
		}

		$id = (int)($task['id'] ?? 0);
		$uid = 'vikunja-task-' . $id . '@integration_vikunja';
		$title = (string)($task['title'] ?? '');
		$url = (string)($task['url'] ?? '');

		$properties = [
			'UID' => [$uid, []],
			'X-FILENAME' => [$uid . '.ics', []],
			'SUMMARY' => [$title, []],
			'DTSTAMP' => [new DateTimeImmutable('now', new \DateTimeZone('UTC')), []],
			'DTSTART' => [$dtStart->setTimezone(new \DateTimeZone('UTC')), []],
			'DTEND' => [$dtEnd->setTimezone(new \DateTimeZone('UTC')), []],
			'STATUS' => ['CONFIRMED', []],
			'TRANSP' => ['TRANSPARENT', []],
			'CATEGORIES' => ['Vikunja', []],
		];

		$description = trim(strip_tags((string)($task['description'] ?? '')));
		if ($url !== '') {
			$description = trim($description . "\n" . $url);
			$properties['URL'] = [$url, []];
		}
		if ($description !== '') {
			$properties['DESCRIPTION'] = [$description, []];
		}

		return $properties;
	}

	public function formatUtc(DateTimeInterface $date): string {
		return DateTimeImmutable::createFromInterface($date)->setTimezone(new \DateTimeZone('UTC'))->format('Ymd\THis\Z');
	}

	public function eventStart(array $task): ?DateTimeImmutable {
		return $this->dateParser->parse(isset($task['start_date']) ? (string)$task['start_date'] : null)
			?? $this->dateParser->parse(isset($task['due_date']) ? (string)$task['due_date'] : null)
			?? $this->dateParser->parse(isset($task['end_date']) ? (string)$task['end_date'] : null);
	}
}
