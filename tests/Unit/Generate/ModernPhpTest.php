<?php

declare(strict_types=1);

namespace Tests\Unit\Generate;

use Codeception\Test\Unit;
use FilesystemIterator;
use Maslosoft\ApiFacades\Base\GenericClient;
use Maslosoft\ApiFacades\Build\Builder;
use Maslosoft\ApiFacades\Config;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class ModernPhpTest extends Unit
{
	private array $temporaryDirectories = [];

	protected function _after(): void
	{
		foreach ($this->temporaryDirectories as $directory)
		{
			$files = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
				RecursiveIteratorIterator::CHILD_FIRST
			);
			foreach ($files as $file)
			{
				$file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
			}
			rmdir($directory);
		}
	}

	public function testEscapesEndpointAndParameterNamesInGeneratedPhp(): void
	{
		$path = "/api/items'";
		$namespace = $this->generate([
			'paths' => [
				$path => [
					'get' => [
						'parameters' => [
							['name' => "filter'key", 'in' => 'query', 'required' => true, 'schema' => ['type' => 'string']],
							['name' => "X-Quote's", 'in' => 'header', 'schema' => ['type' => 'string']],
						],
						'responses' => $this->response(['type' => 'string']),
					],
					'post' => [
						'requestBody' => [
							'required' => true,
							'content' => ['application/json' => ['schema' => ['type' => 'object']]],
						],
						'responses' => $this->response(['type' => 'object']),
					],
				],
			],
		]);
		$client = new class extends GenericClient
		{
			public array $captured = [];
			public mixed $response = 'ok';

			public function getData(string $endpoint, string $method, array $params = [], mixed $body = [], array $headers = [], array $request = []): mixed
			{
				$this->captured = compact('endpoint', 'method', 'params', 'body', 'headers');
				return $this->response;
			}
		};
		$class = $namespace . '\Verbs\ItemsVerb';
		$verb = new $class($client);
		$this->assertSame('ok', $verb->get('filter value', 'header value'));
		$this->assertSame($path, $client->captured['endpoint']);
		$this->assertSame(["filter'key" => 'filter value'], $client->captured['params']);
		$this->assertSame(["X-Quote's" => 'header value'], $client->captured['headers']);
		$this->assertSame('ok', $verb->get('filter value'));
		$this->assertSame([], $client->captured['headers']);

		$client->response = ['ok' => true];
		$this->assertSame(['ok' => true], $verb->post(['name' => 'Ada']));
		$this->assertSame($path, $client->captured['endpoint']);
		$this->assertSame(['name' => 'Ada'], $client->captured['body']);

		$this->expectException(\RuntimeException::class);
		$this->expectExceptionMessage("Expected string response for GET {$path}.");
		$verb->get('filter value');
	}

	public function testGeneratesModelsNamedAfterReservedPhpTypes(): void
	{
		$names = ['bool', 'false', 'float', 'int', 'iterable', 'mixed', 'never', 'null', 'object', 'parent', 'self', 'string', 'true', 'void'];
		$spec = ['paths' => [], 'components' => ['schemas' => []]];
		foreach ($names as $name)
		{
			$spec['components']['schemas'][$name] = [
				'type' => 'object',
				'properties' => ['value' => ['type' => 'string']],
			];
			$spec['paths']['/api/' . $name] = [
				'get' => ['responses' => $this->response(['$ref' => '#/components/schemas/' . $name])],
			];
		}

		$namespace = $this->generate($spec);
		foreach ($names as $name)
		{
			$class = $namespace . '\\Models\\' . ucfirst($name) . 'Type';
			$this->assertTrue(class_exists($class), $class);
			$this->assertTrue(property_exists($class, 'value'));
		}
	}

	private function response(array $schema): array
	{
		return ['200' => ['description' => 'Success', 'content' => ['application/json' => ['schema' => $schema]]]];
	}

	private function generate(array $spec): string
	{
		$id = bin2hex(random_bytes(6));
		$directory = sys_get_temp_dir() . '/api-facades-modern-' . $id;
		mkdir($directory, 0777, true);
		$this->temporaryDirectories[] = $directory;
		$namespace = 'Acme\\Modern' . $id;
		$spec = array_replace(['openapi' => '3.0.3', 'info' => ['title' => 'Test', 'version' => '1.0']], $spec);
		file_put_contents($directory . '/openapi.json', json_encode($spec, JSON_THROW_ON_ERROR));
		file_put_contents($directory . '/config.php', '<?php return ' . var_export([
			'input' => ['location' => 'openapi.json'],
			'output' => ['namespace' => $namespace, 'discoverOutput' => false, 'path' => 'generated'],
		], true) . ';');

		(new Builder(Config::load($directory . '/config.php')))->build();
		$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory . '/generated', FilesystemIterator::SKIP_DOTS));
		foreach ($files as $file)
		{
			if ($file->getExtension() === 'php')
			{
				require_once $file->getPathname();
			}
		}

		return $namespace;
	}
}
