<?php

declare(strict_types=1);
namespace CoiSA\ServiceProvider\Test\Regression;

use CoiSA\ServiceProvider\Adapter\InteropServiceProviderAdapter;
use CoiSA\ServiceProvider\ServiceProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use RuntimeException;

final class LazyExtensionCompositionTest extends TestCase
{
    public function testLocalAndWrappedExtensionsRunOnceWithoutChangingFactoryMerging(): void
    {
        $container = new class implements ContainerInterface {
            public function get($id)
            {
                throw new RuntimeException('Unexpected container read');
            }
            public function has($id): bool
            {
                return false;
            }
        };
        foreach ([false, true] as $loadFirst) {
            $calls = [];
            $wrapped = new ServiceProvider();
            $wrapped->setFactory('shared', static fn () => 'wrapped factory');
            $wrapped->extend('shared', static function ($container, $previous) use (&$calls) {
                $calls[] = 'wrapped';
                return $previous . 'W';
            });
            $wrapped->extend('distinct', static fn () => 'distinct');
            $adapter = new InteropServiceProviderAdapter($wrapped);
            $adapter->setFactory('shared', static fn () => 'local factory');
            if ($loadFirst) {
                $adapter->getExtensions();
            }
            $adapter->extend('shared', static function ($container, $previous) use (&$calls) {
                $calls[] = 'local';
                return $previous . 'L';
            });
            $extensions = $adapter->getExtensions();
            self::assertTrue(is_callable($extensions['shared']));
            self::assertSame($loadFirst ? 'WL' : 'LW', $adapter->getExtension('shared')($container, ''));
            self::assertSame($loadFirst ? ['wrapped', 'local'] : ['local', 'wrapped'], $calls);
            self::assertSame('distinct', $adapter->getExtension('distinct')($container));
            self::assertSame('wrapped factory', $adapter->getFactory('shared')($container));
        }
    }

    public function testNumericStringExtensionIdsLoadThroughEitherGetter(): void
    {
        $container = $this->createMock(ContainerInterface::class);
        foreach (['getExtensions', 'getFactories'] as $getter) {
            $wrapped = new ServiceProvider();
            $wrapped->extend('0', static fn ($container, $previous) => $previous . 'W');
            $adapter = new InteropServiceProviderAdapter($wrapped);
            $adapter->extend('0', static fn ($container, $previous) => $previous . 'L');
            $adapter->$getter();
            self::assertSame('LW', $adapter->getExtension('0')($container, ''));
            self::assertSame('LW', $adapter->getExtensions()['0']($container, ''));
            self::assertSame([], $adapter->getFactories());
            self::assertSame('LW', $adapter->getExtension('0')($container, ''));
        }
    }
}
