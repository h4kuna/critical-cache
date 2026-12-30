<?php declare(strict_types = 1);

namespace h4kuna\CriticalCache\Tests\Unit\Services;

use DateTimeImmutable;
use h4kuna\CriticalCache\PSR16\Locking\CacheLock;
use h4kuna\CriticalCache\PSR16\MemoryCache;
use h4kuna\CriticalCache\Services\UseOneTimeService;
use h4kuna\CriticalCache\Tests\Mock\CriticalSectionMock;
use h4kuna\CriticalCache\Tests\Mock\CriticalSectionSpy;
use h4kuna\CriticalCache\Tests\Mock\ValidServiceFactory;
use Tester\Assert;
use Tester\TestCase;
use function sleep;

require_once __DIR__ . '/../../bootstrap.php';

final class UseOneTimeServiceTest extends TestCase
{

	public function testBasic(): void
	{
		$service = self::createService();

		Assert::null($service->get('foo'));
		Assert::same('Lorem', $service->set('foo', 'Lorem', 2));
		Assert::same('Lorem', $service->get('foo'));
		Assert::null($service->get('foo'));
		Assert::null($service->get('bar'));

		Assert::same('Lorem', $service->set('foo', 'Lorem', 2));
		sleep(2);
		Assert::null($service->get('foo'));
	}

	public function testValidFrom(): void
	{
		$service = self::createService();

		Assert::null($service->get('foo'));
		Assert::same('Lorem', $service->set('foo', 'Lorem', 4, new DateTimeImmutable('+2 seconds')));
		Assert::null($service->get('foo'));
		sleep(2);
		Assert::same('Lorem', $service->get('foo'));
		sleep(2);
		Assert::null($service->get('foo'));

		Assert::same('Lorem', $service->set('foo', 'Lorem', 1, new DateTimeImmutable('+1 seconds')));
		sleep(2);
		Assert::null($service->get('foo'));
	}

	public function testParallelProcessTakesValueFirst(): void
	{
		$validService = ValidServiceFactory::create();
		$criticalSection = new CriticalSectionSpy(static function () use ($validService): void {
			$validService->delete('foo');
		});
		$service = new UseOneTimeService($validService, new CacheLock(new MemoryCache(), $criticalSection, ''));
		$service->set('foo', 'Lorem');

		Assert::null($service->get('foo'));
		Assert::count(1, $criticalSection->names);
	}

	private static function createService(): UseOneTimeService
	{
		return new UseOneTimeService(ValidServiceFactory::create(), new CacheLock(new MemoryCache(), new CriticalSectionMock(), ''));
	}

}

(new UseOneTimeServiceTest())->run();
