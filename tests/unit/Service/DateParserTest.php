<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Tests\Unit\Service;

use DateTimeImmutable;
use OCA\Vikunja\Service\DateParser;
use PHPUnit\Framework\TestCase;

class DateParserTest extends TestCase {

	private DateParser $parser;

	protected function setUp(): void {
		$this->parser = new DateParser();
	}

	public function testTreatsVikunjaEmptyDateAsUnset(): void {
		$this->assertNull($this->parser->parse('0001-01-01T00:00:00Z'));
		$this->assertNull($this->parser->parse(''));
		$this->assertNull($this->parser->parse(null));
	}

	public function testParsesIsoDate(): void {
		$parsed = $this->parser->parse('2026-12-31T17:00:00Z');
		$this->assertInstanceOf(DateTimeImmutable::class, $parsed);
		$this->assertSame('2026-12-31', $parsed->format('Y-m-d'));
	}

	public function testOverdueAndDueSoon(): void {
		$now = new DateTimeImmutable('2026-06-01T12:00:00Z');
		$this->assertTrue($this->parser->isOverdue(new DateTimeImmutable('2026-05-31T12:00:00Z'), $now));
		$this->assertFalse($this->parser->isOverdue(new DateTimeImmutable('2026-06-02T12:00:00Z'), $now));
		$this->assertTrue($this->parser->isDueSoon(new DateTimeImmutable('2026-06-05T12:00:00Z'), $now));
		$this->assertFalse($this->parser->isDueSoon(new DateTimeImmutable('2026-06-20T12:00:00Z'), $now));
		$this->assertFalse($this->parser->isDueSoon(new DateTimeImmutable('2026-05-31T12:00:00Z'), $now));
	}
}
