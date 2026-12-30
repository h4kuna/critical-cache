<?php declare(strict_types = 1);

namespace h4kuna\CriticalCache\Interfaces;

use h4kuna\CriticalCache\Exceptions\LockFailedException;

interface CompareStoredValueInterface
{

	public const CacheValue = '1';

	/**
	 * @throws LockFailedException
	 */
	public function get(string $key): ?string;

	/**
	 * @throws LockFailedException
	 */
	public function isEqual(
		string $key,
		string $value = self::CacheValue,
	): bool;

}
