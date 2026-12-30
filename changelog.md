# v3.0

The locks use [symfony/lock](https://symfony.com/doc/current/components/lock.html) instead of `malkusch/lock` and only one process builds a missing value, the others wait for it.

## Does it affect me?

**Do you use only `CacheLockingFactory` with a path and the methods of `CacheLocking`?** Replace the package, the code is the same:

```sh
composer remove malkusch/lock
composer require h4kuna/critical-cache:^3.0 symfony/lock
```

The cache and the locks are still stored in the filesystem by default. Redis is optional.

The stored cache stays valid, only `UniqueHashQueueService` generates new queues and `PauseAfterUse` forgets the running pause. Do not run v2 and v3 over the same cache at the same time, their locks do not see each other.

## Breaking changes

- `symfony/lock` 6.4 or newer replaces `malkusch/lock`. Older versions of `symfony/lock` and `nette/caching` older than 3.3.1 can not be installed together with this package.
- `UseOneTimeService` requires `CacheLocking` as the second argument.
- `PauseServiceInterface` has a new method `isPauseOver()`. Classes extending `PauseService` do not need any change.
- `ValidityAwareCache::set()`: the absolute end of validity is used as is, the relative one is counted from the start of validity.
- `MemoryCache::set()` with zero or negative TTL deletes the item, as PSR-16 requires.

Own locks and own instances of `CacheLock`:

| v2 | v3 |
|---|---|
| `Lock\Lock`, `Lock\LockOriginal`, `Lock\LockOriginalAbstract` | `Lock\CriticalSection` |
| `Lock\Malkusch\CriticalSection`, `Lock\Malkusch\CriticalSectionOriginal` | `Lock\Symfony\SymfonyCriticalSection` |
| `new CacheLock($cache, $lock)` | `new CacheLock($cache, $criticalSection, $namespace)` |

## New

- `CacheLocking::load()` protects against the cache stampede. The callback runs in one process, the others wait and read its result.
- `RedisStreamNotifier` wakes up all the waiting processes at once, it is optional and needs `ext-redis`.
- `LockFailedException` is thrown when the storage of locks does not work. It implements `Psr\SimpleCache\CacheException`.
- All exceptions are documented by `@throws`.
- `nette/caching` 4, `beste/clock` 4 and `h4kuna/data-type` 4 are supported.

## Fixed

- `UniqueHashQueueService` and `PauseAfterUse` used keys forbidden by PSR-16, so they failed with `nette/caching` 4.
- A one-time token could be used more than once by parallel requests.
- Locks of different namespaces blocked each other, a nested `load()` of the same key in another namespace never finished.
- `UniqueHashQueueService` mixed queues of data sets which differ only in private or protected properties.
- `PauseAfterUse` loaded the processor at the end of the pause and the pause was longer than requested.
