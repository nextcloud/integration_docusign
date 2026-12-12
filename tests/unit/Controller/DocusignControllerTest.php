<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\DocuSign\Tests\Unit\Controller;

use OCA\DocuSign\AuditLog\Operation;
use OCA\DocuSign\Controller\DocusignController;
use OCA\DocuSign\Service\DocusignAPIService;
use OCA\DocuSign\Service\UtilsService;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IAppConfig;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\Log\Audit\CriticalActionPerformedEvent;
use PHPUnit\Framework\MockObject\MockObject;
use Test\TestCase;

class DocusignControllerTest extends TestCase {
	private IAppConfig&MockObject $appConfig;
	private DocusignAPIService&MockObject $apiService;
	private UtilsService&MockObject $utilsService;
	/** @var list<CriticalActionPerformedEvent> */
	private array $events = [];
	private DocusignController $controller;

	protected function setUp(): void {
		parent::setUp();
		$this->appConfig = $this->createMock(IAppConfig::class);
		$this->apiService = $this->createMock(DocusignAPIService::class);
		$this->utilsService = $this->createMock(UtilsService::class);
		$eventDispatcher = $this->createMock(IEventDispatcher::class);
		$eventDispatcher->method('dispatchTyped')
			->willReturnCallback(function (CriticalActionPerformedEvent $event): void {
				$this->events[] = $event;
			});
		$this->controller = new DocusignController(
			'integration_docusign',
			$this->createMock(IRequest::class),
			$this->appConfig,
			$this->createMock(IL10N::class),
			$this->createMock(IURLGenerator::class),
			$this->apiService,
			$this->utilsService,
			$eventDispatcher,
			'admin',
		);
	}

	public function testSetConfigLogsChangedKeyNamesOnly(): void {
		$this->controller->setDocusignConfig(['docusign_client_id' => 'client-id', 'docusign_client_secret' => 'client-secret']);

		$this->assertCount(1, $this->events);
		$this->assertEvent(Operation::AdminConfigUpdated, ['changedKeys' => 'docusign_client_id, docusign_client_secret'], $this->events[0]);
	}

	public function testSetConfigWithEmptyTokenLogsDisconnectedAccount(): void {
		$this->controller->setDocusignConfig(['docusign_token' => '']);

		$this->assertCount(1, $this->events);
		$this->assertEvent(Operation::AccountDisconnected, [], $this->events[0]);
	}

	public function testOauthRedirectLogsConnectedAccount(): void {
		$this->appConfig->method('getValueString')->willReturnMap([
			['integration_docusign', 'docusign_oauth_state', '', true, 'state'],
			['integration_docusign', 'docusign_user_email', '', true, 'owner@example.com'],
		]);
		$this->utilsService->method('getEncryptedAppValue')->willReturn('value');
		$this->apiService->method('requestOAuthAccessToken')->willReturn(['access_token' => 'access-token', 'refresh_token' => 'refresh-token']);
		$this->apiService->method('apiRequest')->willReturn([]);

		$this->controller->oauthRedirect('code', 'state');

		$this->assertCount(1, $this->events);
		$this->assertEvent(Operation::AccountConnected, ['docusignUserEmail' => 'owner@example.com'], $this->events[0]);
	}

	public function testOauthRedirectWithWrongStateLogsNothing(): void {
		$this->appConfig->method('getValueString')->willReturn('state');
		$this->utilsService->method('getEncryptedAppValue')->willReturn('value');

		$this->controller->oauthRedirect('code', 'other-state');

		$this->assertSame([], $this->events);
	}

	public function testSignStandaloneLogsSentFile(): void {
		$this->utilsService->method('getEncryptedAppValue')->willReturn('value');
		$this->utilsService->method('userHasAccessTo')->willReturn(true);
		$this->apiService->method('emailSignStandalone')->willReturn(['envelopeId' => 'abc']);

		$this->controller->signStandalone(42, ['external@example.com'], ['bob']);

		$this->assertCount(1, $this->events);
		$this->assertEvent(Operation::FileSentForSignature, ['fileId' => 42, 'recipientCount' => 2, 'targetUserIds' => 'bob'], $this->events[0]);
	}

	public function testSignStandaloneFailureLogsNothing(): void {
		$this->utilsService->method('getEncryptedAppValue')->willReturn('value');
		$this->utilsService->method('userHasAccessTo')->willReturn(true);
		$this->apiService->method('emailSignStandalone')->willReturn(['error' => 'failed']);

		$this->controller->signStandalone(42, ['external@example.com']);

		$this->assertSame([], $this->events);
	}

	/**
	 * @param array<string, string|int> $parameters
	 */
	private function assertEvent(Operation $operation, array $parameters, CriticalActionPerformedEvent $event): void {
		$this->assertSame($parameters, $event->getParameters());
		$this->assertSame(count($parameters), substr_count($event->getLogMessage(), '%'));
		if (method_exists($event, 'getOperation')) {
			$this->assertSame($operation->value, $event->getOperation());
		}
	}
}
