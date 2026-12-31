<?php

namespace Tempest\Discovery\Tests;

use DI\Container;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\TraceableAdapter;
use Tempest\Container\GenericContainer;
use Tempest\Discovery\BootDiscovery;
use Tempest\Discovery\DiscoveryCache;
use Tempest\Discovery\DiscoveryCacheStrategy;
use Tempest\Discovery\DiscoveryConfig;
use Tempest\Discovery\DiscoveryLocation;
use Tempest\Discovery\Tests\Fixtures\ContainerWithoutAutowiring;
use Tempest\Discovery\Tests\Fixtures\DependencyForItemWithClosureSkip;
use Tempest\Discovery\Tests\Fixtures\DiscoveryForItemWithClosureSkip;
use Tempest\Discovery\Tests\Fixtures\MyDiscoveryClass;

final class DiscoveryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        MyDiscoveryClass::$discoveredItem = null;
    }

    #[Test]
    public function standalone_discovery(): void
    {
        $container = new GenericContainer();

        (new BootDiscovery(
            container: $container,
            config: new DiscoveryConfig(locations: [
                new DiscoveryLocation(
                    namespace: 'Tempest\Discovery\Tests\Fixtures',
                    path: __DIR__ . '/Fixtures',
                ),
            ]),
        ))();

        $this->assertNotNull(MyDiscoveryClass::$discoveredItem);
        $this->assertSame('check', MyDiscoveryClass::$discoveredItem->name);
    }

    #[Test]
    public function skip_discovery_with_closure(): void
    {
        $container = new GenericContainer();

        $bootDiscovery = fn () => (new BootDiscovery(
            container: $container,
            config: new DiscoveryConfig(),
        ))(
            discoveryClasses: [
                DiscoveryForItemWithClosureSkip::class,
            ],
            discoveryLocations: [
                new DiscoveryLocation(
                    namespace: 'Tempest\Discovery\Tests\Fixtures',
                    path: __DIR__ . '/Fixtures',
                ),
            ],
        );

        // Should be skipped
        DiscoveryForItemWithClosureSkip::$discovered = false;
        $container->singleton(DependencyForItemWithClosureSkip::class, new DependencyForItemWithClosureSkip(true));
        $bootDiscovery();
        $this->assertFalse(DiscoveryForItemWithClosureSkip::$discovered);

        // Should not be skipped
        DiscoveryForItemWithClosureSkip::$discovered = false;
        $container->singleton(DependencyForItemWithClosureSkip::class, new DependencyForItemWithClosureSkip(false));
        $bootDiscovery();
        $this->assertTrue(DiscoveryForItemWithClosureSkip::$discovered);
    }

    #[Test]
    public function discovery_with_other_container(): void
    {
        $container = new Container();

        (new BootDiscovery(
            container: $container,
            config: new DiscoveryConfig(locations: [
                new DiscoveryLocation(
                    namespace: 'Tempest\Discovery\Tests\Fixtures',
                    path: __DIR__ . '/Fixtures',
                ),
            ]),
        ))();

        $this->assertNotNull(MyDiscoveryClass::$discoveredItem);
        $this->assertSame('check', MyDiscoveryClass::$discoveredItem->name);
    }

    #[Test]
    public function non_autowired_container_with_fallback(): void
    {
        $container = new ContainerWithoutAutowiring();

        (new BootDiscovery(
            container: $container,
            config: new DiscoveryConfig(locations: [
                new DiscoveryLocation(
                    namespace: 'Tempest\Discovery\Tests\Fixtures',
                    path: __DIR__ . '/Fixtures',
                ),
            ]),
        ))();

        $this->assertNotNull(MyDiscoveryClass::$discoveredItem);
        $this->assertSame('check', MyDiscoveryClass::$discoveredItem->name);
    }

    #[Test]
    public function cached_locations_are_restored_once(): void
    {
        $location = new DiscoveryLocation(
            namespace: 'Tempest\Discovery\Tests\Fixtures',
            path: __DIR__ . '/Fixtures',
        );

        $pool = new TraceableAdapter(new ArrayAdapter());
        $cache = new DiscoveryCache(DiscoveryCacheStrategy::FULL, $pool);

        $cache->store(
            $location,
            new BootDiscovery(
                container: new GenericContainer(),
                config: new DiscoveryConfig(locations: [$location]),
            )->build(),
        );

        $pool->clearCalls();

        (new BootDiscovery(
            container: new GenericContainer(),
            config: new DiscoveryConfig(locations: [$location]),
            cache: $cache,
        ))();

        $this->assertCount(1, $pool->getCalls());
        $this->assertSame('check', MyDiscoveryClass::$discoveredItem?->name);
    }
}
