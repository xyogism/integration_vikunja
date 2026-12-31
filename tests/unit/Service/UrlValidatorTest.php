<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Vikunja\Tests\Unit\Service;

use OCA\Vikunja\Service\UrlValidator;
use PHPUnit\Framework\TestCase;

class UrlValidatorTest extends TestCase {

	private UrlValidator $validator;

	protected function setUp(): void {
		$this->validator = new UrlValidator();
	}

	public function testNormalizesHttpsHostAndStripsTrailingSlashAndDot(): void {
		$this->assertSame(
			'https://vikunja.example.com',
			$this->validator->normalize('https://Vikunja.Example.COM./'),
		);
		$this->assertSame('vikunja.example.com', $this->validator->host('https://Vikunja.Example.COM./'));
		$this->assertSame(443, $this->validator->port('https://vikunja.example.com'));
	}

	public function testKeepsNonDefaultPortAndPlainPath(): void {
		$this->assertSame(
			'https://vikunja.example.com:8443/vikunja',
			$this->validator->normalize('https://vikunja.example.com:8443/vikunja/'),
		);
		$this->assertSame(8443, $this->validator->port('https://vikunja.example.com:8443/vikunja'));
	}

	public function testRejectsHttp(): void {
		$this->assertNull($this->validator->normalize('http://vikunja.example.com'));
		$this->assertNull($this->validator->normalize('http://vikunja.example.com:3456'));
	}

	public function testRejectsNonHttpSchemes(): void {
		$this->assertNull($this->validator->normalize('javascript:alert(1)'));
		$this->assertNull($this->validator->normalize('file:///etc/passwd'));
		$this->assertNull($this->validator->normalize('ftp://vikunja.example.com'));
	}

	public function testRejectsUserinfoQueryAndFragments(): void {
		$this->assertNull($this->validator->normalize('https://user:pass@vikunja.example.com'));
		$this->assertNull($this->validator->normalize('https://vikunja.example.com/?next=https://evil.example'));
		$this->assertNull($this->validator->normalize('https://vikunja.example.com/#token'));
	}

	public function testRejectsPathTricks(): void {
		$this->assertNull($this->validator->normalize('https://vikunja.example.com/../admin'));
		$this->assertNull($this->validator->normalize('https://vikunja.example.com/%2e%2e/admin'));
		$this->assertNull($this->validator->normalize('https://vikunja.example.com/foo/../../etc'));
		$this->assertNull($this->validator->normalize('https://vikunja.example.com/foo\\bar'));
		$this->assertNull($this->validator->normalize('https://vikunja.example.com//evil.example'));
	}

	public function testNormalizesIpv6Host(): void {
		$this->assertSame(
			'https://[2001:db8::1]:8443',
			$this->validator->normalize('https://[2001:DB8::1]:8443/'),
		);
		$this->assertSame('2001:db8::1', $this->validator->host('https://[2001:db8::1]:8443'));
		$this->assertTrue($this->validator->matchesEndpoint(
			'https://[2001:db8::1]:8443/api/v2/user',
			'https://[2001:db8::1]:8443',
		));
		$this->assertFalse($this->validator->matchesEndpoint(
			'https://[2001:db8::1]/api/v2/user',
			'https://[2001:db8::1]:8443',
		));
	}

	public function testMatchesHostAndPort(): void {
		$this->assertTrue($this->validator->matchesEndpoint(
			'https://VIKUNJA.example.com./api/v2/user',
			'https://vikunja.example.com',
		));
		$this->assertTrue($this->validator->matchesEndpoint(
			'https://vikunja.example.com:443/api/v2/tasks',
			'https://vikunja.example.com',
		));
		$this->assertFalse($this->validator->matchesEndpoint(
			'https://other.example.com/api/v2/user',
			'https://vikunja.example.com',
		));
		$this->assertFalse($this->validator->matchesEndpoint(
			'https://vikunja.example.com:8443/api/v2/user',
			'https://vikunja.example.com',
		));
		$this->assertFalse($this->validator->matchesEndpoint(
			'http://vikunja.example.com/api/v2/user',
			'https://vikunja.example.com',
		));
	}

	public function testRejectsEmptyAndOverlong(): void {
		$this->assertNull($this->validator->normalize(''));
		$this->assertNull($this->validator->normalize('https://' . str_repeat('a', 3000) . '.example.com'));
	}
}
