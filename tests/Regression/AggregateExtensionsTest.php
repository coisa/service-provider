<?php

declare(strict_types=1);
namespace CoiSA\ServiceProvider\Test\Regression;

use CoiSA\ServiceProvider\AggregateServiceProvider;
use CoiSA\ServiceProvider\LaminasConfigServiceProvider;
use CoiSA\ServiceProvider\ServiceProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use RuntimeException;

final class AggregateExtensionsTest extends TestCase
{
    public function testSharedExtensionsComposeInProviderOrderAndKeepFactoryPrecedence(): void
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
        $first = new LaminasConfigServiceProvider(['featureA' => true]);
        $second = new LaminasConfigServiceProvider(['featureB' => true]);
        $aggregate = new AggregateServiceProvider([$first, $second]);
        $extension = $aggregate->getExtension('config');
        self::assertSame(['featureA' => true, 'featureB' => true], $extension($container, []));
        $a = new ServiceProvider();
        $a->extend('shared', static fn ($container, $previous) => $previous . 'A');
        $a->extend('distinct', static fn () => 'distinct');
        $a->setFactory('same', static fn () => 'A');
        $b = new ServiceProvider();
        $b->extend('shared', static fn ($container, $previous) => $previous . 'B');
        $b->setFactory('same', static fn () => 'B');
        foreach ([false => 'AB!', true => 'BA!'] as $prepend => $expected) {
            $aggregate = new AggregateServiceProvider([$a]);
            $prepend ? $aggregate->prepend($b) : $aggregate->append($b);
            $aggregate->extend('shared', static fn ($container, $previous) => $previous . '!');
            self::assertSame($expected, $aggregate->getExtension('shared')($container, ''));
            self::assertSame('distinct', $aggregate->getExtension('distinct')($container));
            self::assertSame($prepend ? 'A' : 'B', $aggregate->getFactory('same')($container));
            $aggregate->setFactory('same', static fn () => 'local');
            self::assertSame('local', $aggregate->getFactory('same')($container));
        }
    }

    public function testRepeatedLocalExtensionsDoNotCaptureProviderExtensions(): void
    {
        $container = $this->createMock(ContainerInterface::class);
        foreach ([false => 'ABC', true => 'ACB'] as $prepend => $expected) {
            $provider = new ServiceProvider();
            $provider->extend('shared', static fn ($container, $previous) => $previous . 'A');
            $aggregate = new AggregateServiceProvider([$provider]);
            $aggregate->extend('shared', static fn ($container, $previous) => $previous . 'B');
            $aggregate->extend('shared', static fn ($container, $previous) => $previous . 'C', (bool) $prepend);
            for ($read = 0; $read < 2; ++$read) {
                self::assertSame($expected, $aggregate->getExtension('shared')($container, ''));
                self::assertSame($expected, $aggregate->getExtensions()['shared']($container, ''));
            }
        }
    }
}
