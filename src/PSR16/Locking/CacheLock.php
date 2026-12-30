<?php declare(strict_types = 1);

namespace h4kuna\CriticalCache\PSR16\Locking;

use Closure;
use DateInterval;
use h4kuna\CriticalCache\Exceptions\LockFailedException;
use h4kuna\CriticalCache\Lock\CriticalSection;
use h4kuna\CriticalCache\PSR16\CacheLocking;
use h4kuna\CriticalCache\Utils\Dependency;
use Psr\SimpleCache\CacheInterface;

final class CacheLock implements CacheLocking
{

	public function __construct(
		private CacheInterface $cache,
		private CriticalSection $criticalSection,
		private string $namespace,
	)
	{
	}

	/**
	 * @throws LockFailedException
	 */
	public function clear(): bool
	{
		return $this->synchronized(__METHOD__, static fn (CacheInterface $cache): bool => $cache->clear());
	}

	/**
	 * @param Closure(CacheInterface): T $callback
	 * @return T
	 *
	 * @template T
	 *
	 * @param-immediately-invoked-callable $callback
	 * @throws LockFailedException
	 */
	public function synchronized(
		string $key,
		Closure $callback,
	)
	{
		return $this->criticalSection->synchronized($this->lockName($key), fn () => $callback($this->cache));
	}

	/**
	 * Without locking
	 */
	public function get(
		string $key,
		mixed $default = null,
	): mixed
	{
		return $this->cache->get($key, $default);
	}

	/**
	 * @param iterable<string> $keys
	 * @return iterable<string, mixed>
	 */
	public function getMultiple(
		iterable $keys,
		mixed $default = null,
	): iterable
	{
		foreach ($keys as $key) {
			yield $key => $this->get($key) ?? $default;
		}
	}

	/**
	 * @param iterable<mixed, mixed> $values
	 *
	 * @throws LockFailedException
	 */
	public function setMultiple(
		iterable $values,
		int|DateInterval|null $ttl = null,
	): bool
	{
		$return = false;
		foreach ($values as $key => $value) {
			/** @var int|string $key */
			$return = $this->set((string) $key, $value, $ttl) || $return;
		}

		return $return;
	}

	/**
	 * @throws LockFailedException
	 */
	public function set(
		string $key,
		mixed $value,
		int|DateInterval|null $ttl = null,
	): bool
	{
		return $this->synchronized($key, static fn (CacheInterface $cache): bool => $cache->set($key, $value, $ttl));
	}

	/**
	 * @param iterable<string> $keys
	 *
	 * @throws LockFailedException
	 */
	public function deleteMultiple(iterable $keys): bool
	{
		$return = false;
		foreach ($keys as $key) {
			$return = $this->delete($key) || $return;
		}

		return $return;
	}

	/**
	 * @throws LockFailedException
	 */
	public function delete(string $key): bool
	{
		return $this->synchronized($key, static fn (CacheInterface $cache): bool => $cache->delete($key));
	}

	public function has(string $key): bool
	{
		return $this->cache->has($key);
	}

	/**
	 * @param Closure(Dependency, CacheInterface, string): T $callback
	 * @return T
	 *
	 * @template T
	 *
	 * @param-immediately-invoked-callable $callback
	 * @throws LockFailedException
	 */
	public function load(
		string $key,
		Closure $callback,
	)
	{
		$data = $this->cache->get($key);
		if ($data !== null) {
			return $data;
		}

		$build = function () use ($key, $callback): mixed {
			$data = $this->cache->get($key);
			if ($data === null) {
				$dependency = new Dependency();
				$data = $callback($dependency, $this->cache, $key);
				$this->cache->set($key, $data, $dependency->ttl);
			}

			return $data;
		};

		return $this->criticalSection->singleFlight(
			$this->lockName($key),
			$build,
			fn (): mixed => $this->cache->get($key) ?? $this->criticalSection->synchronized($this->lockName($key), $build),
		);
	}

	private function lockName(string $key): string
	{
		return "_lock.$this->namespace:$key";
	}

}
