<?php

declare(strict_types=1);

/**
 * This file is part of coisa/service-provider.
 *
 * This source file is subject to the license that is bundled
 * with this source code in the file LICENSE.
 *
 * @link      https://github.com/coisa/service-provider
 * @copyright Copyright (c) 2020-2022 Felipe Sayão Lobato Abreu <github@felipeabreu.com.br>
 * @license   https://opensource.org/licenses/MIT MIT License
 */

namespace CoiSA\ServiceProvider\Test\Unit;

use CoiSA\ServiceProvider\Adapter\InteropServiceProviderAdapter;
use CoiSA\ServiceProvider\Extension\CallableExtension;
use Interop\Container\ServiceProviderInterface;
use Prophecy\Prophecy\ObjectProphecy;

/**
 * Class InteropServiceProviderAdapterTest.
 *
 * @package CoiSA\ServiceProvider\Test\Unit
 *
 * @internal
 * @coversDefaultClass \CoiSA\ServiceProvider\Adapter\InteropServiceProviderAdapter
 */
final class InteropServiceProviderAdapterTest extends ServiceProviderTestCase
{
    /** @var ObjectProphecy|ServiceProviderInterface */
    private $interopServiceProvider;

    /** @var mixed[] */
    private $factories;

    /** @var mixed[] */
    private $extensions;

    protected function setUp(): void
    {
        $this->interopServiceProvider = $this->prophesize(ServiceProviderInterface::class);

        $this->factories = [
            uniqid('factory', true),
            uniqid('factory', true),
            uniqid('factory', true),
        ];

        $this->extensions = [
            'first' => new CallableExtension(static fn () => 'first'),
            'second' => new CallableExtension(static fn () => 'second'),
            'third' => new CallableExtension(static fn () => 'third'),
        ];

        $this->interopServiceProvider->getFactories()->willReturn($this->factories);
        $this->interopServiceProvider->getExtensions()->willReturn($this->extensions);
    }

    /**
     * @covers ::getFactories
     */
    public function testGetFactoriesWillReturnSameFactoriesFromGivenInteropServiceProvider(): void
    {
        static::assertSame(
            $this->factories,
            $this->getServiceProvider()->getFactories()
        );
    }

    /**
     * @covers ::getExtensions
     */
    public function testGetExtensionsWillReturnSameExtensionsFromGivenInteropServiceProvider(): void
    {
        static::assertSame(
            $this->extensions,
            $this->getServiceProvider()->getExtensions()
        );
    }

    protected function createServiceProvider(): InteropServiceProviderAdapter
    {
        return new InteropServiceProviderAdapter($this->interopServiceProvider->reveal());
    }
}
