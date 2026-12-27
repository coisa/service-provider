<?php

declare(strict_types=1);
namespace CoiSA\ServiceProvider\Test\Regression;

use CoiSA\ServiceProvider\Adapter\AbstractLazyLoadServiceProviderAdapter;
use CoiSA\ServiceProvider\ServiceProvider;
use Interop\Container\ServiceProviderInterface;
use PHPUnit\Framework\TestCase;
use Throwable;

final class LazyDirectLookupTest extends TestCase
{
    public function testDirectAndListFirstLookupsInitializeOnceAndPreserveLocalEntries(): void
    {
        foreach (['factory', 'extension'] as $kind) {
            foreach ([false, true] as $listFirst) {
                $wrapped = new ServiceProvider();
                $wrapped->setFactory('known', static fn () => 'factory');
                $wrapped->extend('known', static fn () => 'extension');
                $adapter = new class($wrapped) extends AbstractLazyLoadServiceProviderAdapter {
                    private $wrapped;
                    public $loads = 0;
                    public function __construct(ServiceProviderInterface $wrapped)
                    {
                        $this->wrapped = $wrapped;
                    }
                    protected function getLazyLoadServiceProvider(): ServiceProviderInterface
                    {
                        ++$this->loads;
                        return $this->wrapped;
                    }
                };
                $adapter->setFactory('local', static fn () => 'local');
                $adapter->extend('local', static fn () => 'local');
                $getter = $kind === 'factory' ? 'getFactory' : 'getExtension';
                $bulk = $kind === 'factory' ? 'getFactories' : 'getExtensions';
                if ($listFirst) {
                    $adapter->$bulk();
                }
                self::assertSame($wrapped->$getter('known'), $adapter->$getter('known'));
                self::assertNotNull($adapter->$getter('local'));
                $adapter->getFactories();
                $adapter->getExtensions();
                self::assertSame(1, $adapter->loads);
                try {
                    $wrapped->$getter('missing');
                    self::fail('Missing entry accepted');
                } catch (Throwable $expected) {
                    try {
                        $adapter->$getter('missing');
                        self::fail('Missing adapter entry accepted');
                    } catch (Throwable $actual) {
                        self::assertSame(get_class($expected), get_class($actual));
                        self::assertSame($expected->getMessage(), $actual->getMessage());
                    }
                }
            }
        }
    }
}
