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

namespace CoiSA\ServiceProvider\Adapter;

use CoiSA\ServiceProvider\Extension\ServiceProviderExtensionInterface;
use CoiSA\ServiceProvider\Factory\ServiceProviderFactoryInterface;
use CoiSA\ServiceProvider\ServiceProvider;
use Interop\Container\ServiceProviderInterface;

/**
 * Class AbstractLazyLoadServiceProviderAdapter.
 *
 * @package CoiSA\ServiceProvider\Adapter
 */
abstract class AbstractLazyLoadServiceProviderAdapter extends ServiceProvider
{
    /**
     * @var ServiceProviderInterface
     */
    private $serviceProvider;

    /**
     * @return {@inheritdoc}
     */
    public function getFactories(): array
    {
        $this->lazyLoadServiceProvider();

        return parent::getFactories();
    }

    /**
     * @return {@inheritdoc}
     */
    public function getExtensions(): array
    {
        $this->lazyLoadServiceProvider();

        return parent::getExtensions();
    }

    public function getFactory(string $id): ServiceProviderFactoryInterface
    {
        $this->lazyLoadServiceProvider();

        return parent::getFactory($id);
    }

    public function getExtension(string $id): ServiceProviderExtensionInterface
    {
        $this->lazyLoadServiceProvider();

        return parent::getExtension($id);
    }

    abstract protected function getLazyLoadServiceProvider(): ServiceProviderInterface;

    /**
     * Initialize the adapter.
     */
    private function lazyLoadServiceProvider(): void
    {
        if ($this->serviceProvider) {
            return;
        }

        $this->serviceProvider = $this->getLazyLoadServiceProvider();

        $this->factories  = array_merge(
            $this->factories,
            $this->serviceProvider->getFactories()
        );

        $this->extensions = array_merge_recursive(
            $this->extensions,
            $this->serviceProvider->getExtensions()
        );
    }
}
