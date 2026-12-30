<?php declare(strict_types = 1);

namespace h4kuna\CriticalCache\Tests\Mock;

use h4kuna\CriticalCache\Interfaces\RandomGeneratorInterface;
use Tester\Assert;
use function intdiv;

final class RandomGeneratorMock implements RandomGeneratorInterface
{

	private const LETTERS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

	/**
	 * @var int<0, max>
	 */
	private int $counter = 0;

	public function __construct(private ?DataSetEntity $dataSet = null)
	{
	}

	public function execute(?object $dataSet = null): string
	{
		Assert::same($dataSet, $this->dataSet);

		return self::toLetters($this->counter++);
	}

	/**
	 * 0 => A, 25 => Z, 26 => AA, 27 => AB, ... like string increment before PHP 8.5
	 *
	 * @param int<0, max> $number
	 * @return non-empty-string
	 */
	private static function toLetters(int $number): string
	{
		$letters = '';
		do {
			$letters = self::LETTERS[$number % 26] . $letters;
			$number = intdiv($number, 26) - 1;
		} while ($number >= 0);

		return $letters;
	}

}
