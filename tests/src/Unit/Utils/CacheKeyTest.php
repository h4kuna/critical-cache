<?php declare(strict_types = 1);

namespace h4kuna\CriticalCache\Tests\Unit\Utils;

use h4kuna\CriticalCache\Utils\CacheKey;
use Tester\Assert;
use Tester\TestCase;

require_once __DIR__ . '/../../bootstrap.php';

final class CacheKeyTest extends TestCase
{

	public function testKeyIsValidForPsr16(): void
	{
		$key = CacheKey::hash(self::class . '{a:1:{s:1:"b";i:1;}}');

		Assert::match('~^[A-Za-z0-9_.]{1,64}$~', $key);
		Assert::same($key, CacheKey::hash(self::class . '{a:1:{s:1:"b";i:1;}}'));
		Assert::notSame($key, CacheKey::hash(self::class));
	}

}

(new CacheKeyTest())->run();
