<?php declare(strict_types = 1);

namespace h4kuna\CriticalCache\Exceptions;

use Psr\SimpleCache\CacheException;
use Throwable;

/**
 * The storage of locks does not work, for example Redis is not available.
 */
final class LockFailedException extends RuntimeException implements CacheException
{

	private function __construct(
		string $message,
		Throwable $previous,
	)
	{
		parent::__construct($message, $previous);
	}

	public static function fromStorage(Throwable $previous): self
	{
		return new self('Storage of locks can not be created.', $previous);
	}

	public static function forAcquire(
		string $name,
		Throwable $previous,
	): self
	{
		return new self("Lock \"$name\" can not be acquired.", $previous);
	}

	public static function forRelease(
		string $name,
		Throwable $previous,
	): self
	{
		return new self("Lock \"$name\" can not be released.", $previous);
	}

}
