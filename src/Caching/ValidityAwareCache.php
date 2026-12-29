<?php declare(strict_types = 1);

namespace h4kuna\CriticalCache\Caching;

use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;
use h4kuna\CriticalCache\Caching\ValidityAware\TimeRangeEncoder;
use h4kuna\CriticalCache\Caching\ValidityAware\TimeRangeItem;
use h4kuna\CriticalCache\Contracts\ValidityAwareCacheContract;
use h4kuna\CriticalCache\Exceptions\LogicException;
use h4kuna\CriticalCache\PSR16\Expire;
use Psr\Clock\ClockInterface;
use Psr\SimpleCache\CacheInterface;
use function is_int;
use function max;

/**
 * @phpstan-import-type TypeSave from TimeRangeEncoder
 */
final readonly class ValidityAwareCache implements ValidityAwareCacheContract
{

	public function __construct(
		private CacheInterface $cache,
		private ClockInterface $clock,
		private TimeRangeEncoder $timeRangeEncoder,
	)
	{
	}

	public function get(string $key): TimeRangeItem
	{
		/** @var TypeSave|null $value */
		$value = $this->cache->get($key);

		return $this->timeRangeEncoder->decode($value);
	}

	public function delete(string $key): void
	{
		$this->cache->delete($key);
	}

	public function set(
		string $key,
		int|DateInterval|DateTimeInterface $validTo,
		int|DateInterval|DateTimeInterface|null $validFrom = null,
		string $value = '',
	): void
	{
		$now = $this->clock->now();
		$validFromDate = Expire::toDate($validFrom, $this->clock);
		$validToDate = self::createValidTo($validTo, $validFromDate, $now);

		if ($validFromDate !== null && $validFromDate >= $validToDate) {
			throw new LogicException('Parameters $from and $to are invalid, because $from is higher or equal to $to.');
		}

		$this->cache->set($key, $this->timeRangeEncoder->encode($validFromDate, $validToDate, $value), $now->diff($validToDate));
	}

	private static function createValidTo(
		int|DateInterval|DateTimeInterface $validTo,
		?DateTimeInterface $validFrom,
		DateTimeImmutable $now,
	): DateTimeInterface
	{
		if ($validTo instanceof DateTimeInterface) {
			return $validTo;
		}

		$start = $now;
		if ($validFrom !== null) {
			$start = max($now, DateTimeImmutable::createFromInterface($validFrom));
		}

		if (is_int($validTo)) {
			return $start->modify("$validTo seconds");
		}

		return $start->add($validTo);
	}

}
