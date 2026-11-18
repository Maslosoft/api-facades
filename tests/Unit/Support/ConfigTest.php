<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use Codeception\Test\Unit;
use Maslosoft\ApiFacades\Config;
use Maslosoft\ApiFacades\Config\GenerateConfigs\ModuleConfig;
use Maslosoft\ApiFacades\Config\GenerateConfigs\OperationConfig;
use Maslosoft\ApiFacades\Exceptions\ConfigurationException;
use Maslosoft\ApiFacades\Namers\Module\UrlNamer;
use Maslosoft\ApiFacades\Namers\Operations\OperationId;
use Maslosoft\ApiFacades\Processors\Url\DropLastPart;

class ConfigTest extends Unit
{
	public function testExposesMergedNamerConfiguration(): void
	{
		$config = Config::load(dirname(__DIR__) . '/Generate/data/api-facades.01.yml');

		$this->assertSame(UrlNamer::class, $config->getModuleNamerConfig()['class']);
		$this->assertSame('api', $config->getModuleNamerConfig()['processors']['trimUrl']['prefix']);
		$this->assertSame(OperationId::class, $config->getOperationNamerConfig()['class']);
		$this->assertSame($config, $config->output->getConfig());
	}
	public function testRunsConfiguredOperationProcessors(): void
	{
		$config = Config::load(dirname(__DIR__) . '/Generate/data/api-facades.01.yml');
		$operations = new OperationConfig($config, ['namer' => [
			'class' => OperationId::class,
			'processors' => ['dropLast' => ['class' => DropLastPart::class]],
		]]);

		$this->assertInstanceOf(OperationId::class, $operations->namer);
		$operations->namer->setOperationId('admin/run/get');
		$this->assertSame('run', $operations->namer->getName());
	}

	public function testRejectsInvalidNamerWithConfigurationError(): void
	{
		$config = Config::load(dirname(__DIR__) . '/Generate/data/api-facades.01.yml');
		$this->expectException(ConfigurationException::class);
		$this->expectExceptionMessage('Configured module namer must implement ModuleNamer.');
		new ModuleConfig($config, ['namer' => ['class' => \stdClass::class]]);
	}

	public function testRejectsInvalidProcessorWithConfigurationError(): void
	{
		$config = Config::load(dirname(__DIR__) . '/Generate/data/api-facades.01.yml');
		$this->expectException(ConfigurationException::class);
		$this->expectExceptionMessage('Configured namer processors must implement Processor.');
		new OperationConfig($config, ['namer' => [
			'class' => OperationId::class,
			'processors' => ['invalid' => ['class' => \stdClass::class]],
		]]);
	}
}
