<?php

namespace Maslosoft\ApiFacades\Config\GenerateConfigs;

use Maslosoft\ApiFacades\Base\GenericOperation;
use Maslosoft\ApiFacades\Config;
use Maslosoft\ApiFacades\Exceptions\ConfigurationException;
use Maslosoft\ApiFacades\Interfaces\Processor;
use Maslosoft\ApiFacades\Interfaces\ProcessorAware;
use Maslosoft\ApiFacades\Interfaces\ConfigAware;
use Maslosoft\ApiFacades\Interfaces\OperationNamer;
use Maslosoft\ApiFacades\Traits\ConfigAwareTrait;
use Maslosoft\EmbeDi\EmbeDi;

class OperationConfig implements ConfigAware
{
	use ConfigAwareTrait;

	public OperationNamer $namer;

	public string $baseClass;

	/**
	 * @param Config              $config
	 * @param array<string,mixed> $data
	 */
	public function __construct(Config $config, array $data = [])
	{
		$this->config = $config;
		$this->baseClass = $data['baseClass'] ?? GenericOperation::class;
		$namerCfg = (array)($data['namer'] ?? []);
		$processorConfigs = $this->normalizeProcessorConfigs((array)($namerCfg['processors'] ?? []));
		unset($namerCfg['processors']);
		$namer = EmbeDi::fly()->apply($namerCfg);
		if (!$namer instanceof OperationNamer)
		{
			throw new ConfigurationException('Configured operation namer must implement OperationNamer.');
		}
		$this->namer = $namer;

		if ($processorConfigs !== [] && !$namer instanceof ProcessorAware)
		{
			throw new ConfigurationException('A namer with configured processors must implement ProcessorAware.');
		}
		foreach ($processorConfigs as $processorName => $processorCfg)
		{
			$processor = EmbeDi::fly()->apply($processorCfg);
			if (!$processor instanceof Processor)
			{
				throw new ConfigurationException('Configured namer processors must implement Processor.');
			}
			$namer->processors[$processorName] = $processor;
		}
	}

	/**
	 * @param array<string, mixed> $configs
	 * @return array<string, array<string, mixed>>
	 */
	private function normalizeProcessorConfigs(array $configs): array
	{
		$normalized = [];

		foreach ($configs as $name => $config)
		{
			if (!is_array($config))
			{
				continue;
			}
			if (isset($config['class']))
			{
				$normalized[(string)$name] = $config;
				continue;
			}
			if (isset($config['processors']) && is_array($config['processors']))
			{
				foreach ($this->normalizeProcessorConfigs($config['processors']) as $childName => $childConfig)
				{
					$normalized[$childName] = $childConfig;
				}
			}
		}

		return $normalized;
	}
}
