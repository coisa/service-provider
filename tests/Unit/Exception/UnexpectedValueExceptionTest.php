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

namespace CoiSA\ServiceProvider\Test\Unit\Exception;

use CoiSA\ServiceProvider\Exception\UnexpectedValueException;
use RuntimeException;

/**
 * Class UnexpectedValueExceptionTest.
 *
 * @package CoiSA\ServiceProvider\Test\Unit\Exception
 *
 * @internal
 * @coversDefaultClass \CoiSA\ServiceProvider\Exception\UnexpectedValueException
 */
final class UnexpectedValueExceptionTest extends ServiceProviderExceptionTestCase
{
    /**
     * @covers ::forFactoryNotFound
     * @covers ::forExtensionNotFound
     */
    public function testMissingEntryFactoriesPreserveTheConcreteTypeAndContext(): void
    {
        $previous = new RuntimeException('original failure');
        foreach (['forFactoryNotFound' => 'Factory', 'forExtensionNotFound' => 'Extension'] as $method => $kind) {
            $exception = UnexpectedValueException::$method('missing.service', 17, $previous);

            static::assertSame(UnexpectedValueException::class, get_class($exception));
            static::assertSame($kind . ' "missing.service" was not found.', $exception->getMessage());
            static::assertSame(17, $exception->getCode());
            static::assertSame($previous, $exception->getPrevious());
        }
    }

    protected function getException(): UnexpectedValueException
    {
        return new UnexpectedValueException();
    }
}
