<?php

namespace Michaeljennings\Broker\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Michaeljennings\Broker\Events\CacheableFlushed;
use Michaeljennings\Broker\Tests\Fixtures\SoftDeletingCacheableModel;
use PHPUnit\Framework\Attributes\Test;

class ObserverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('test_data', static function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->softDeletes();
        });
    }

    #[Test]
    public function it_flushes_the_cache_once_on_save_with_a_model_booted_hook()
    {
        $cacheable = new SoftDeletingCacheableModel(['id' => 1]);
        $anotherModel = new SoftDeletingCacheableModel(['id' => 2]);

        broker()->put($cacheable, 'foo', 'bar');
        broker()->put($anotherModel, 'foo', 'baz');

        $flushes = $this->captureFlushes();

        $cacheable->save();

        $this->assertSame('Default name', $cacheable->name);
        $this->assertNull(broker()->get($cacheable, 'foo'));
        $this->assertSame('baz', broker()->get($anotherModel, 'foo'));
        $this->assertCount(1, $flushes);
    }

    #[Test]
    public function it_flushes_the_cache_when_an_entity_is_updated()
    {
        $cacheable = SoftDeletingCacheableModel::create();

        broker()->put($cacheable, 'foo', 'bar');

        $flushes = $this->captureFlushes();

        $cacheable->update(['name' => 'Updated name']);

        $this->assertNull(broker()->get($cacheable, 'foo'));
        // A model update fires both updated and saved.
        $this->assertCount(2, $flushes);
    }

    #[Test]
    public function it_flushes_the_cache_when_an_entity_is_restored()
    {
        $cacheable = SoftDeletingCacheableModel::create();
        $cacheable->delete();

        broker()->put($cacheable, 'foo', 'bar');

        $flushes = $this->captureFlushes();

        $cacheable->restore();

        $this->assertNull(broker()->get($cacheable, 'foo'));
        // A soft-delete restore fires updated, saved, and restored.
        $this->assertCount(3, $flushes);
    }

    #[Test]
    public function it_flushes_the_cache_when_an_entity_is_deleted()
    {
        $cacheable = SoftDeletingCacheableModel::create();

        broker()->put($cacheable, 'foo', 'bar');

        $flushes = $this->captureFlushes();

        $cacheable->delete();

        $this->assertNull(broker()->get($cacheable, 'foo'));
        $this->assertCount(1, $flushes);
    }

    private function captureFlushes(): Collection
    {
        $flushes = new Collection();

        Event::listen(CacheableFlushed::class, static function (CacheableFlushed $event) use ($flushes): void {
            $flushes->push($event);
        });

        return $flushes;
    }
}
