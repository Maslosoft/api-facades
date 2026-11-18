<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use Codeception\Test\Unit;
use Maslosoft\ApiFacades\Exceptions\BadVerbException;
use Maslosoft\ApiFacades\Models\Verb;
use Tests\Models\Clients\TestingClient;

class VerbTest extends Unit
{
	public function testUnsupportedVerbReportsClientClassAndMethod(): void
	{
		$verb = new Verb(['get' => static fn(): array => []], new TestingClient(), 'listUsers');
		$this->expectException(BadVerbException::class);
		$this->expectExceptionMessage(TestingClient::class . "::listUsers() does not support verb 'post'.");
		$verb->post();
	}
}
