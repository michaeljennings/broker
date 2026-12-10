# Broker [![Tests](https://github.com/michaeljennings/broker/actions/workflows/tests.yml/badge.svg?branch=master)](https://github.com/michaeljennings/broker/actions/workflows/tests.yml) [![Coverage Status](https://coveralls.io/repos/github/michaeljennings/broker/badge.svg?branch=master)](https://coveralls.io/github/michaeljennings/broker?branch=master)

Broker is a Laravel package for caching values by object. For example, you can cache a user's navigation items against the user model.

```php
broker()->put($user, 'navigation', $navigationItems);
```

## Requirements

| Laravel | Tested PHP versions |
| --- | --- |
| 12.x | 8.2–8.5 |
| 13.x | 8.3–8.5 |

Broker 2.x requires PHP 8.2 or later and Illuminate 12 or later. The Illuminate constraints allow future majors to resolve through Composer. The table lists the versions covered by CI.

Use a Laravel cache store that supports tags, such as Redis or Memcached. [Laravel cache tags](https://laravel.com/docs/13.x/cache#cache-tags)

## Installation

```sh
composer require "michaeljennings/broker:^2.0"
```

Laravel automatically discovers Broker's service provider and facade alias.

### Upgrading from Broker 1.x

- Upgrade the application to Laravel 12 or later and use a PHP version listed above for your Laravel release.
- Models using Broker's `Cacheable` trait register the observer automatically. On Laravel 13, Broker registers it after the model boots and preserves the model's own `booted()` hook. If you register the observer yourself on a model without the trait, call `observe()` from that model's `booted()` method.
- Omitting the TTL in `put()` or `remember()` gives a 60-minute lifetime. Integer TTLs are in minutes, and a Carbon instance specifies an absolute expiration time.

## Cacheable Entities

Implement the `Michaeljennings\Broker\Contracts\Cacheable` interface. Return a key for the entity type from `getCacheKey()` and an identifier for the individual entity from `getKey()`.

```php
class Dummy implements \Michaeljennings\Broker\Contracts\Cacheable
{
    public function __construct(private int $id)
    {
    }

    public function getCacheKey()
    {
        return self::class;
    }

    public function getKey()
    {
        return $this->id;
    }
}
```

### Cacheable Models

Use the `Michaeljennings\Broker\Traits\Cacheable` trait on Eloquent models. It uses the table name as the cache key and clears the model's entries when it is saved, updated, deleted, or restored.

```php
use Illuminate\Database\Eloquent\Model;

class Dummy extends Model implements \Michaeljennings\Broker\Contracts\Cacheable
{
    use \Michaeljennings\Broker\Traits\Cacheable;
}
```

## Usage

Broker can be accessed either by its facade, its helper method, or through its IOC binding.

```php
// Facade
Michaeljennings\Broker\Facades\Broker::get($cacheable, 'key');
// Helper
broker($cacheable, 'key');
// IOC Binding
app(Michaeljennings\Broker\Contracts\Broker::class)->get($cacheable, 'key');
```

### Retrieving Items From Cache

The `get` method is used to retrieve an item for the cacheable entity. If the item does not exist `null` will be returned.

```php
broker()->get($cacheable, 'key');
```

#### Checking If An Item Exists

The `has` method will check if the key has been set for the cacheable entity.

```php
broker()->has($cacheable, 'key');
```

#### Retrieve/Store

`remember()` returns the cached value or runs the callback and caches its result. The optional fourth argument accepts the same TTL as `put()`.

```php
broker()->remember($cacheable, 'key', function () {
    return DB::table('users')->get();
});
```

### Storing Items In The Cache

`put()` and `remember()` cache new entries for 60 minutes by default. Pass an integer to set a different lifetime in minutes or a Carbon instance to set an exact deadline.

```php
broker()->put($cacheable, 'key', 'value');
broker()->put($cacheable, 'key', 'value', 15);
broker()->put($cacheable, 'key', 'value', now()->addMinutes(15));
```

#### Storing Items Forever

`forever()` stores an item without an expiration time. You can remove it with `forget()` or by flushing the entity's cache.

```php
broker()->forever($cacheable, 'key', 'value');
```

### Removing Items From The Cache

The `forget` method will remove a specific item from the cache.

```php
broker()->forget($cacheable, 'key');
```

Or you may remove all of the items for a cacheable entity with the `flush` method.

```php
broker()->flush($cacheable);
```

Occasionally changes in your application may require you to flush the cache for every entity of a cacheable type, for example you need to clear the cache for every user, but want the rest of the cache to remain.

To this you can use the `flushAll` method and pass it the class you want to flush.

```php
broker()->flushAll(App\Models\User::class);
```

## Running the tests

```sh
composer install
composer test
```
