<?php

namespace Maslosoft\ApiFacades\Namers\Operations;

use Maslosoft\ApiFacades\Interfaces\OperationIdAware;
use Maslosoft\ApiFacades\Interfaces\OperationNamer;
use Maslosoft\ApiFacades\Interfaces\Processor;
use Maslosoft\ApiFacades\Interfaces\ProcessorAware;
use Maslosoft\ApiFacades\Traits\OperationIdAwareTrait;

class OperationId implements OperationNamer, OperationIdAware, ProcessorAware
{
	use OperationIdAwareTrait;

	/** @var array<array-key, Processor> */
	public array $processors = [];

	public function getName(): string
	{
		$operationId = $this->operationId;
		foreach ($this->processors as $processor)
		{
			$processed = $processor->process($operationId);
			if ($processed !== null)
			{
				$operationId = (string)$processed;
			}
		}
		$operationId = trim($operationId);
		if($operationId === '')
		{
			return '';
		}
		$parts = preg_split('/[.\/]+/', $operationId);
		$segment = is_array($parts) ? (string)end($parts) : $operationId;

		if(preg_match('/[^a-zA-Z0-9]/', $segment))
		{
			$segment = preg_replace('/[^a-zA-Z0-9]+/', ' ', $segment);
			$segment = str_replace(' ', '', ucwords(strtolower(trim($segment))));
			return $segment === '' ? '' : lcfirst($segment);
		}
		return $segment === '' ? '' : lcfirst($segment);
	}
}
