<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Service;

use DateTimeImmutable;
use DateTimeInterface;
use Exception;

class DateParser {

	/**
	 * Vikunja uses year 0001 as the empty date sentinel.
	 */
	public function parse(?string $value): ?DateTimeImmutable {
		if ($value === null) {
			return null;
		}
		$value = trim($value);
		if ($value === '' || str_starts_with($value, '0001-01-01')) {
			return null;
		}
		try {
			return new DateTimeImmutable($value);
		} catch (Exception) {
			return null;
		}
	}

	public function isOverdue(?DateTimeInterface $due, DateTimeInterface $now): bool {
		return $due !== null && $due < $now;
	}

	public function isDueSoon(?DateTimeInterface $due, DateTimeInterface $now, int $days = 7): bool {
		if ($due === null || $due < $now) {
			return false;
		}
		$limit = DateTimeImmutable::createFromInterface($now)->modify('+' . $days . ' days');
		return $due <= $limit;
	}
}
