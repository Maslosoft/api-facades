<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use Codeception\Test\Unit;
use Maslosoft\ApiFacades\Interfaces\NameAware;
use Maslosoft\ApiFacades\Interfaces\NamespaceAware;
use Maslosoft\ApiFacades\Traits\NameAwareTrait;
use Maslosoft\ApiFacades\Traits\NamespaceAwareTrait;

class AwareTraitsTest extends Unit
{
	public function testConsumerCanImplementAwareInterfacesWithFluentTraits(): void
	{
		$consumer = new class implements NameAware, NamespaceAware {
			use NameAwareTrait;
			use NamespaceAwareTrait;
		};

		$this->assertSame($consumer, $consumer->setName('Users')->setNamespace('Acme\\Api'));
		$this->assertSame('Users', $consumer->getName());
		$this->assertSame('Acme\\Api', $consumer->getNamespace());

		$consumer->setName('Accounts')->setNamespace('Acme\\Billing');
		$this->assertSame('Accounts', $consumer->getName());
		$this->assertSame('Acme\\Billing', $consumer->getNamespace());
	}
}
