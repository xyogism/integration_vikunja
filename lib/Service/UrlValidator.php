<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Service;

class UrlValidator {

	public const MAX_LENGTH = 2048;

	/**
	 * Normalize and validate a Vikunja server URL.
	 *
	 * Only http and https URLs with a host are accepted. Credentials, fragments,
	 * and unexpected schemes are rejected. A trailing slash is stripped.
	 */
	public function normalize(string $url): ?string {
		$url = trim($url);
		if ($url === '' || strlen($url) > self::MAX_LENGTH) {
			return null;
		}

		$parts = parse_url($url);
		if ($parts === false) {
			return null;
		}

		$scheme = strtolower($parts['scheme'] ?? '');
		if ($scheme !== 'http' && $scheme !== 'https') {
			return null;
		}

		$host = $parts['host'] ?? '';
		if ($host === '' || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
			return null;
		}

		$path = $parts['path'] ?? '';
		if (str_contains($path, '..')) {
			return null;
		}

		$port = isset($parts['port']) ? ':' . $parts['port'] : '';
		$path = rtrim($path, '/');

		return $scheme . '://' . $host . $port . $path;
	}

	public function isValid(string $url): bool {
		return $this->normalize($url) !== null;
	}
}
