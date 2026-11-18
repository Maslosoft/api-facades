<?php

declare(strict_types=1);

namespace Tests\Unit\Logging;

use Codeception\Test\Unit;

class LoggingTest extends Unit
{
	public function testPreservesContextAndSeverityForLoggingHelpers(): void
	{
		// Capture the real stdout handler in a separate process; PHP output buffering
		// does not capture writes to php://stdout.
		$script = 'require ' . var_export(dirname(__DIR__, 3) . '/vendor/autoload.php', true) . ';' . <<<'PHP'
\Maslosoft\ApiFacades\Logging\log('base message', \Monolog\Level::Notice, ['request_id' => 'base']);
\Maslosoft\ApiFacades\Logging\debug('debug message', ['request_id' => 'debug']);
\Maslosoft\ApiFacades\Logging\info('info message', ['request_id' => 'info']);
\Maslosoft\ApiFacades\Logging\warn('warn message', ['request_id' => 'warn']);
\Maslosoft\ApiFacades\Logging\error('error message', ['request_id' => 'error']);
PHP;
		$process = proc_open([PHP_BINARY, '-r', $script], [
			1 => ['pipe', 'w'],
			2 => ['pipe', 'w'],
		], $pipes);
		$this->assertIsResource($process);
		$output = stream_get_contents($pipes[1]);
		$errors = stream_get_contents($pipes[2]);
		fclose($pipes[1]);
		fclose($pipes[2]);
		$this->assertSame(0, proc_close($process), $errors);
		$this->assertSame('', $errors);

		foreach (['base' => 'NOTICE', 'debug' => 'DEBUG', 'info' => 'INFO', 'warn' => 'WARNING', 'error' => 'ERROR'] as $helper => $level)
		{
			$this->assertStringContainsString(
				'api-facades.' . $level . ': ' . $helper . ' message {"request_id":"' . $helper . '"}',
				$output,
			);
		}
	}
}
