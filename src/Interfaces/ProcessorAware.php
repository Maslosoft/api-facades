<?php

declare(strict_types=1);

namespace Maslosoft\ApiFacades\Interfaces;

interface ProcessorAware
{
	/** @var array<array-key, Processor> */
	public array $processors { get; set; }
}
