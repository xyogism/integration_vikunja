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

	public function testAcceptsHttpsAndStripsTrailingSlash(): void {
		$this->assertSame('https://vikunja.example.com', $this->validator->normalize('https://vikunja.example.com/'));
	}

	public function testAcceptsHttpWithPortAndPath(): void {
		$this->assertSame('http://vikunja.example.com:3456/vikunja', $this->validator->normalize('http://vikunja.example.com:3456/vikunja/'));
	}

	public function testRejectsNonHttpSchemes(): void {
		$this->assertNull($this->validator->normalize('javascript:alert(1)'));
		$this->assertNull($this->validator->normalize('file:///etc/passwd'));
		$this->assertNull($this->validator->normalize('ftp://vikunja.example.com'));
	}

	public function testRejectsCredentialsAndFragments(): void {
		$this->assertNull($this->validator->normalize('https://user:pass@vikunja.example.com'));
		$this->assertNull($this->validator->normalize('https://vikunja.example.com/#token'));
	}

	public function testRejectsPathTraversal(): void {
		$this->assertNull($this->validator->normalize('https://vikunja.example.com/../admin'));
	}

	public function testRejectsEmptyAndOverlong(): void {
		$this->assertNull($this->validator->normalize(''));
		$this->assertNull($this->validator->normalize('https://' . str_repeat('a', 3000) . '.example.com'));
	}
}
