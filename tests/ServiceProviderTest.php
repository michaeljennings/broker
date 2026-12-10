<?php

namespace Michaeljennings\Broker\Tests;

use Michaeljennings\Broker\Contracts\Broker;
use PHPUnit\Framework\Attributes\Test;

class ServiceProviderTest extends TestCase
{
    #[Test]
    public function it_registers_the_service()
    {
        $this->assertInstanceOf(Broker::class, $this->app->make(Broker::class));
        $this->assertInstanceOf(Broker::class, $this->app->make('broker'));
    }
}