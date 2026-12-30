<?php declare(strict_types = 1);

namespace h4kuna\CriticalCache\Lock\Symfony;

use Closure;
use h4kuna\CriticalCache\Exceptions\LockFailedException;
use h4kuna\CriticalCache\Lock\CriticalSection;
use h4kuna\CriticalCache\Lock\Notification\Notifier;
use Symfony\Component\Lock\Exception\ExceptionInterface;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\LockInterface;

/**
 * Without the notifier the waiting processes take the lock one by one after it is released. Blocking stores
 * (FlockStore, PostgreSqlStore, ...) wake them up, the others (RedisStore, ...) poll.
 * With the notifier all the waiting processes wake up at once.
 */
final class SymfonyCriticalSection implements CriticalSection
{

	/**
	 * @param float $ttl lifetime of the lock for expiring stores (Redis, Memcached, ...), a crashed process does not block the others forever
	 * @param float $waitTimeout how long to wait for the notification, then the process falls back to the lock
	 */
	public function __construct(
		private LockFactory $lockFactory,
		private ?Notifier $notifier = null,
		private float $ttl = 300.0,
		private float $waitTimeout = 5.0,
	)
	{
	}

	public function synchronized(
		string $name,
		Closure $callback,
	): mixed
	{
		$lock = $this->lockFactory->createLock($name, $this->ttl);
		self::acquire($lock, $name, true);
		try {
			return $callback();
		} finally {
			self::release($lock, $name);
		}
	}

	public function singleFlight(
		string $name,
		Closure $callback,
		Closure $afterWait,
	): mixed
	{
		$listener = $this->notifier?->listen($name);
		$lock = $this->lockFactory->createLock($name, $this->ttl);
		if (self::acquire($lock, $name, false)) {
			try {
				return $callback();
			} finally {
				self::release($lock, $name);
				// after release, so every process which failed to take the lock is already listening
				$this->notifier?->notify($name);
			}
		}

		if ($listener === null) {
			self::acquire($lock, $name, true);
			self::release($lock, $name);
		} else {
			$listener->wait($this->waitTimeout);
		}

		return $afterWait();
	}

	/**
	 * @throws LockFailedException
	 */
	private static function acquire(
		LockInterface $lock,
		string $name,
		bool $blocking,
	): bool
	{
		try {
			return $lock->acquire($blocking);
		} catch (ExceptionInterface $e) {
			throw LockFailedException::forAcquire($name, $e);
		}
	}

	/**
	 * @throws LockFailedException
	 */
	private static function release(
		LockInterface $lock,
		string $name,
	): void
	{
		try {
			$lock->release();
		} catch (ExceptionInterface $e) {
			throw LockFailedException::forRelease($name, $e);
		}
	}

}
