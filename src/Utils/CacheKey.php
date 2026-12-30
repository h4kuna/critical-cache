<?php declare(strict_types = 1);

namespace h4kuna\CriticalCache\Utils;

use function hash;

/**
 * @internal
 */
final class CacheKey
{

	/**
	 * PSR-16 forbids {}()/\@: in keys, so a class name can not be used, and guarantees only 64 characters.
	 */
	public static function hash(string $value): string
	{
		return hash('sha256', $value);
	}

}
