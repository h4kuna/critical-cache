<?php declare(strict_types = 1);

namespace h4kuna\CriticalCache\Services;

use h4kuna\CriticalCache\Contracts\PauseAfterUseContract;
use h4kuna\CriticalCache\Exceptions\LockFailedException;
use h4kuna\CriticalCache\Exceptions\LogicException;
use h4kuna\CriticalCache\Interfaces\PauseServiceInterface;
use h4kuna\CriticalCache\PSR16\CacheLocking;
use h4kuna\CriticalCache\Utils\CacheKey;
use Psr\SimpleCache\CacheInterface;

final readonly class PauseAfterUse implements PauseAfterUseContract
{

	public function __construct(private CacheLocking $cacheLocking)
	{
	}

	/**
	 * @param PauseServiceInterface<T> $pauseService
	 *
	 * @template T
	 *
	 * @throws LockFailedException
	 */
	public function execute(PauseServiceInterface $pauseService): void
	{
		$key = CacheKey::hash($pauseService::class);
		do {
			$value = $this->cacheLocking->synchronized($key, static function (CacheInterface $cache) use (
				$key,
				$pauseService,
			) {
				$value = $cache->get($key);

				if ($value !== null) {
					if ($pauseService->isPauseOver($value) === false) {
						return $value;
					}
				}

				$value = $pauseService->execute();
				if ($value === null) {
					throw new LogicException('Null is not allowed.');
				}
				$cache->set($key, $value, $pauseService->getCacheTtl());

				return null;
			});
		} while ($value !== null && $pauseService->wait($value));
	}

}
