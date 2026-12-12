<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\DocuSign\Tests\Unit\AuditLog;

use OCA\DocuSign\AuditLog\Operation;
use OCP\Log\Audit\CriticalActionPerformedEvent;
use Test\TestCase;

class OperationTest extends TestCase {
	public function testOperationIdsMatchServerFormat(): void {
		foreach (Operation::cases() as $operation) {
			$this->assertMatchesRegularExpression('/^[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*$/', $operation->value);
			$this->assertStringStartsWith('integration_docusign.', $operation->value);
		}
	}

	public function testEventCarriesMessageParametersAndOperation(): void {
		$event = Operation::FileSentForSignature->event('File %s was sent', ['fileId' => 42]);

		$this->assertSame('File %s was sent', $event->getLogMessage());
		$this->assertSame(['fileId' => 42], $event->getParameters());
		$this->assertFalse($event->getObfuscateParameters());
		$this->assertOperation(Operation::FileSentForSignature, $event);
	}

	public function testNullParameterBecomesEmptyString(): void {
		$event = Operation::AccountConnected->event('DocuSign account %s was connected', ['docusignUserEmail' => null]);

		$this->assertSame(['docusignUserEmail' => ''], $event->getParameters());
	}

	private function assertOperation(Operation $operation, CriticalActionPerformedEvent $event): void {
		if (method_exists($event, 'getOperation')) {
			$this->assertSame($operation->value, $event->getOperation());
		}
	}
}
