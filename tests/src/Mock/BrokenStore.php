<?php declare(strict_types = 1);

namespace h4kuna\CriticalCache\Tests\Mock;

use Symfony\Component\Lock\Exception\LockStorageException;
use Symfony\Component\Lock\Key;
use Symfony\Component\Lock\PersistingStoreInterface;

final class BrokenStore implements PersistingStoreInterface
{

	public function save(Key $key): void
	{
		throw new LockStorageException('Storage is down.');
	}

	public function delete(Key $key): void
	{
	}

	public function exists(Key $key): bool
	{
		return false;
	}

	public function putOffExpiration(
		Key $key,
		float $ttl,
	): void
	{
	}

}
