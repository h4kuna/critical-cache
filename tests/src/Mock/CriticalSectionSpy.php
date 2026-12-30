<?php declare(strict_types = 1);

namespace h4kuna\CriticalCache\Tests\Mock;

use Closure;
use h4kuna\CriticalCache\Lock\CriticalSection;

final class CriticalSectionSpy implements CriticalSection
{

	/**
	 * @var list<string>
	 */
	public array $names = [];

	/**
	 * @param Closure(): void $beforeCallback work of a parallel process which was faster to take the lock
	 */
	public function __construct(private readonly Closure $beforeCallback)
	{
	}

	public function synchronized(
		string $name,
		Closure $callback,
	): mixed
	{
		$this->names[] = $name;
		($this->beforeCallback)();

		return $callback();
	}

	public function singleFlight(
		string $name,
		Closure $callback,
		Closure $afterWait,
	): mixed
	{
		return $this->synchronized($name, $callback);
	}

}
