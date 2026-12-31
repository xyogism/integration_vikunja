<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Tests\Unit\Calendar;

use DateTimeInterface;
use OCA\Vikunja\Calendar\CalendarEventMapper;
use OCA\Vikunja\Service\DateParser;
use PHPUnit\Framework\TestCase;

class CalendarEventMapperTest extends TestCase {

	private CalendarEventMapper $mapper;

	protected function setUp(): void {
		$this->mapper = new CalendarEventMapper(new DateParser());
	}

	public function testMapsDueDateToEvent(): void {
		$properties = $this->mapper->toVEventProperties([
			'id' => 42,
			'title' => 'Ship release',
			'due_date' => '2026-12-31T17:00:00+00:00',
			'url' => 'https://vikunja.example.com/tasks/42',
		]);

		$this->assertNotNull($properties);
		$this->assertSame('vikunja-task-42@integration_vikunja', $properties['UID'][0]);
		$this->assertSame('Ship release', $properties['SUMMARY'][0]);
		$this->assertInstanceOf(DateTimeInterface::class, $properties['DTSTART'][0]);
		$this->assertSame('20261231T170000Z', $this->mapper->formatUtc($properties['DTSTART'][0]));
		$this->assertSame('20261231T180000Z', $this->mapper->formatUtc($properties['DTEND'][0]));
	}

	public function testPrefersStartAndEndDates(): void {
		$properties = $this->mapper->toVEventProperties([
			'id' => 7,
			'title' => 'Workshop',
			'start_date' => '2026-07-01T09:00:00Z',
			'end_date' => '2026-07-01T11:00:00Z',
			'due_date' => '2026-07-01T18:00:00Z',
		]);

		$this->assertNotNull($properties);
		$this->assertSame('20260701T090000Z', $this->mapper->formatUtc($properties['DTSTART'][0]));
		$this->assertSame('20260701T110000Z', $this->mapper->formatUtc($properties['DTEND'][0]));
	}

	public function testSkipsTasksWithoutDates(): void {
		$this->assertNull($this->mapper->toVEventProperties([
			'id' => 1,
			'title' => 'Someday',
			'due_date' => null,
		]));
	}

	public function testSearchRowContainsManagerFields(): void {
		$row = $this->mapper->toSearchRow([
			'id' => 3,
			'title' => 'Review',
			'due_date' => '2026-08-01T10:00:00Z',
		], 'alice-vikunja-tasks');

		$this->assertNotNull($row);
		$this->assertSame('VEVENT', $row['type']);
		$this->assertSame('alice-vikunja-tasks', $row['calendar-key']);
		$this->assertSame('vikunja-task-3@integration_vikunja.ics', $row['uri']);
	}
}
