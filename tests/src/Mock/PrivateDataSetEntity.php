<?php declare(strict_types = 1);

namespace h4kuna\CriticalCache\Tests\Mock;

final class PrivateDataSetEntity
{

	public function __construct(private readonly int $id)
	{
	}

	public function id(): int
	{
		return $this->id;
	}

}
