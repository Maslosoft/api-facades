<?php

declare(strict_types=1);

namespace Maslosoft\ApiFacades\Logging;

use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;

function log(string $message, Level $level = Level::Debug, array $context = []): void
{
	static $logger = null;
	if ($logger === null)
	{
		$logger = new Logger('api-facades');
		$logger->pushHandler(new StreamHandler('php://stdout'));
	}
	$logger->log($level, $message, $context);
}

function debug(string $message, array $context = []): void
{
	log($message, Level::Debug, $context);
}

function info(string $message, array $context = []): void
{
	log($message, Level::Info, $context);
}

function warn(string $message, array $context = []): void
{
	log($message, Level::Warning, $context);
}

function error(string $message, array $context = []): void
{
	log($message, Level::Error, $context);
}
