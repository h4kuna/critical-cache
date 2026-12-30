<?php declare(strict_types = 1);

namespace h4kuna\CriticalCache\Contracts;

use h4kuna\CriticalCache\Exceptions\LockFailedException;
use h4kuna\CriticalCache\Interfaces\PauseServiceInterface;

interface PauseAfterUseContract
{

	/**
	 * @param PauseServiceInterface<T> $pauseService
	 *
	 * @template T
	 *
	 * @throws LockFailedException
	 */
	public function execute(PauseServiceInterface $pauseService): void;

}
