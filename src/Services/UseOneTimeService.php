<?php declare(strict_types = 1);

namespace h4kuna\CriticalCache\Services;

use DateInterval;
use DateTimeImmutable;
use h4kuna\CriticalCache\Contracts\UseOneTimeServiceContract;
use h4kuna\CriticalCache\Contracts\ValidityAwareCacheContract;
use h4kuna\CriticalCache\PSR16\CacheLocking;

final readonly class UseOneTimeService implements UseOneTimeServiceContract
{

	public function __construct(
		private ValidityAwareCacheContract $validService,
		private CacheLocking $cacheLocking,
	)
	{
	}

	public function set(
		string $key,
		string $value = self::CacheValue,
		int|DateInterval $ttl = 900,
		?DateTimeImmutable $validFrom = null,
	): string
	{
		$this->validService->set($key, $ttl, $validFrom, $value);

		return $value;
	}

	public function get(string $key): ?string
	{
		// an unknown key does not need the lock
		if ($this->validService->get($key)->value() === null) {
			return null;
		}

		// own lock name, $validService may lock the key itself
		return $this->cacheLocking->synchronized("use-one-time.$key", function () use ($key): ?string {
			$stored = $this->validService->get($key)->value();
			if ($stored !== null) {
				$this->validService->delete($key);
			}

			return $stored;
		});
	}

	public function isEqual(
		string $key,
		string $value = self::CacheValue,
	): bool
	{
		return $this->get($key) === $value;
	}

}
