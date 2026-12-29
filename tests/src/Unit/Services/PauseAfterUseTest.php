<?php declare(strict_types = 1);

namespace h4kuna\CriticalCache\Tests\Unit\Services;

use Beste\Clock\SystemClock;
use h4kuna\CriticalCache\Exceptions\LogicException;
use h4kuna\CriticalCache\Nette\Storage\MemoryTtlStorage;
use h4kuna\CriticalCache\PSR16\Locking\CacheLock;
use h4kuna\CriticalCache\Services\PauseAfterUse;
use h4kuna\CriticalCache\Services\PauseService;
use h4kuna\CriticalCache\Tests\Mock\CriticalSectionMock;
use h4kuna\DataType\Date\Time;
use Nette\Bridges\Psr\PsrCacheAdapter;
use Nette\Caching\Storages\MemoryStorage;
use Tester\Assert;
use Tester\TestCase;
use function round;

require_once __DIR__ . '/../../bootstrap.php';

final class PauseAfterUseTest extends TestCase
{

	public function testExecute(): void
	{
		$cacheLock = new CacheLock(new PsrCacheAdapter(new MemoryTtlStorage(SystemClock::create())), new CriticalSectionMock(), '');
		$service = new PauseAfterUse($cacheLock);
		$pauseService = new class (SystemClock::create(), 3) extends PauseService {

			protected function run(): void
			{
			}

		};

		$start = Time::micro();
		$service->execute($pauseService);
		$service->execute($pauseService);
		Assert::same(3.0, round(Time::micro() - $start));
	}

	public function testPauseEndsBeforeCacheExpires(): void
	{
		// the storage ignores expiration, like nette FileStorage which rounds it up to the whole second
		$cacheLock = new CacheLock(new PsrCacheAdapter(new MemoryStorage()), new CriticalSectionMock(), '');
		$service = new PauseAfterUse($cacheLock);
		$pauseService = new class (SystemClock::create(), 1) extends PauseService {

			public int $runs = 0;

			private int $waits = 0;

			public function wait(mixed $value): bool
			{
				++$this->waits;
				if ($this->waits > 10) {
					throw new LogicException('Busy waiting.');
				}

				return parent::wait($value);
			}

			protected function run(): void
			{
				++$this->runs;
			}

		};

		$service->execute($pauseService);
		$service->execute($pauseService);
		Assert::same(2, $pauseService->runs);
	}

}

(new PauseAfterUseTest())->run();
