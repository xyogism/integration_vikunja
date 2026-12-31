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
	 * Normalize an admin Vikunja base URL.
	 *
	 * The URL must be https, with a host, and without userinfo, a query, or a
	 * fragment. The host is lowercased and a trailing dot is stripped. Port 443
	 * is omitted. Paths may contain only plain segments.
	 */
	public function normalize(string $url): ?string {
		$parts = $this->parse($url, false);
		if ($parts === null) {
			return null;
		}

		$authority = $this->formatHost($parts['host']);
		if ($parts['port'] !== 443) {
			$authority .= ':' . $parts['port'];
		}

		return 'https://' . $authority . $parts['path'];
	}

	public function isValid(string $url): bool {
		return $this->normalize($url) !== null;
	}

	public function host(string $url): ?string {
		$parts = $this->parse($url, true);
		return $parts['host'] ?? null;
	}

	public function port(string $url): ?int {
		$parts = $this->parse($url, true);
		return $parts['port'] ?? null;
	}

	/**
	 * True when the request URL is https and its host and port match the
	 * configured Vikunja endpoint. A missing port means 443.
	 */
	public function matchesEndpoint(string $requestUrl, string $configuredUrl): bool {
		$request = $this->parse($requestUrl, true);
		$configured = $this->parse($configuredUrl, true);
		if ($request === null || $configured === null) {
			return false;
		}

		return $request['host'] === $configured['host']
			&& $request['port'] === $configured['port'];
	}

	/**
	 * @return array{host: string, port: int, path: string}|null
	 */
	private function parse(string $url, bool $allowQuery): ?array {
		$url = trim($url);
		if ($url === '' || strlen($url) > self::MAX_LENGTH) {
			return null;
		}
		if (preg_match('/[\x00-\x1f\x7f]/', $url) === 1) {
			return null;
		}

		$parts = parse_url($url);
		if ($parts === false) {
			return null;
		}

		$scheme = strtolower($parts['scheme'] ?? '');
		if ($scheme !== 'https') {
			return null;
		}
		if (isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
			return null;
		}
		if (!$allowQuery && isset($parts['query'])) {
			return null;
		}

		$host = strtolower($parts['host'] ?? '');
		if (str_starts_with($host, '[') && str_ends_with($host, ']')) {
			$host = substr($host, 1, -1);
		}
		$host = rtrim($host, '.');
		if ($host === '' || !$this->isSafeHost($host)) {
			return null;
		}

		$port = $parts['port'] ?? 443;
		if ($port < 1 || $port > 65535) {
			return null;
		}

		$path = $parts['path'] ?? '';
		if ($path !== '' && $path !== '/') {
			if (preg_match('#^(?:/[A-Za-z0-9._~-]+)+/?$#', $path) !== 1) {
				return null;
			}
			if (preg_match('#(?:^|/)\.\.(?:/|$)#', $path) === 1) {
				return null;
			}
			$path = rtrim($path, '/');
		} else {
			$path = '';
		}

		return [
			'host' => $host,
			'port' => $port,
			'path' => $path,
		];
	}

	private function isSafeHost(string $host): bool {
		if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
			return true;
		}
		return preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)*[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $host) === 1;
	}

	private function formatHost(string $host): string {
		if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
			return '[' . $host . ']';
		}
		return $host;
	}
}
