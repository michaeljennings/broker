<?php

namespace Michaeljennings\Broker\Tests;

use Michaeljennings\Broker\Contracts\Broker;
use Michaeljennings\Broker\Tests\Fixtures\TestModel;
use PHPUnit\Framework\Attributes\Test;

class HelperTest extends TestCase
{
    #[Test]
    public function it_returns_the_broker_instance()
    {
        $broker = broker();

        $this->assertInstanceOf(Broker::class, $broker);
    }

    #[Test]
    public function it_gets_an_item_from_the_cache()
    {
        $cacheable = new TestModel(['id' => 1]);

        broker()->put($cacheable, 'foo', 'bar');

        $this->assertEquals('bar', broker($cacheable, 'foo'));
    }
}