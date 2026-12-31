<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Calendar;

use Sabre\VObject\Component\VEvent;

/**
 * VEVENT that answers $event['UID'] for Nextcloud's AppCalendar wrapper.
 */
class KeyedVEvent extends VEvent {

	#[\Override]
	public function offsetExists(mixed $offset): bool {
		if (is_string($offset) && isset($this->{$offset})) {
			return true;
		}
		return parent::offsetExists($offset);
	}

	#[\Override]
	public function offsetGet(mixed $offset): mixed {
		if (is_string($offset) && isset($this->{$offset})) {
			return $this->{$offset};
		}
		return parent::offsetGet($offset);
	}
}
