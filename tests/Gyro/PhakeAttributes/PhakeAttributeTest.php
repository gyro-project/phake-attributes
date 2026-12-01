<?php

namespace Gyro\PhakeAttributes;

use Phake\IMock;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use PHPUnit\Framework\TestCase;

class PhakeAttributeTest extends TestCase
{
    use PhakeAttributes;

    #[Mock]
    public Foo $foo;
    #[Mock]
    public Bar $bar;
    /* Intentionally without attribute */
    public ?Baz $baz = null;

    #[Mock]
    public \Countable|\Iterator $unionType;

    public function testSymfonyParameterDefaults() : void
    {
        $previous = AutowireDefaults::$parameters;
        AutowireDefaults::$parameters = ['host' => 'example.test', 'debug' => false, 'token' => null];
        try {
            $service = $this->newInstanceWithMockedArgumentsFor(AttributedService::class);
            $this->assertSame($this->bar, $service->bar);
            $this->assertSame('example.test', $service->host);
            $this->assertFalse($service->debug);
            $this->assertNull($service->token);
            $this->assertSame('default', $service->unknown);
        } finally {
            AutowireDefaults::$parameters = $previous;
        }
    }

    public function testMockAttribute() : void
    {
        $this->assertInstanceOf(IMock::class, $this->foo);
        $this->assertInstanceOf(IMock::class, $this->bar);

        $this->assertInstanceOf(Foo::class, $this->foo);
        $this->assertInstanceOf(Bar::class, $this->bar);

        $this->assertNull($this->baz);
    }

    public function testMockArgumentsFor() : void
    {
        $args = $this->mockArgumentsFor(Baz::class);

        $baz = new Baz(...$args);

        $this->assertSame($baz->bar, $this->bar);
        $this->assertSame($baz->foo, $this->foo);
    }

    public function testNewInstanceWithMockArgumentsFor() : void
    {
        $baz = $this->newInstanceWithMockedArgumentsFor(Baz::class);

        $this->assertSame($baz->bar, $this->bar);
        $this->assertSame($baz->foo, $this->foo);
    }

    public function testMockMultipleInterfacesUnionTypes() : void
    {
        $this->assertInstanceOf(\Countable::class, $this->unionType);
        $this->assertInstanceOf(\Iterator::class, $this->unionType);
    }
}

class Foo
{
}

interface Bar
{

}

class Baz
{
    public function __construct(public Foo $foo, public Bar $bar)
    {
    }
}

class AttributedService
{
    public function __construct(
        #[Autowire(service: 'service.bar')] public Bar $bar,
        #[Autowire(param: 'host')] public string $host,
        #[Autowire(param: 'debug')] public bool $debug = true,
        #[Autowire(param: 'token')] public ?string $token = 'fallback',
        #[Autowire(param: 'unknown')] public string $unknown = 'default',
    ) {
    }
}
