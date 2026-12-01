<?php

namespace Zan\CommonBundle\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Zan\CommonBundle\ZanCommonBundle;

class BundleTest extends TestCase
{
    public function testBundleBuildsAndBootsWithACompiledContainer(): void
    {
        $bundle = new ZanCommonBundle();
        $container = new ContainerBuilder();
        $bundle->build($container);
        $container->compile();
        $bundle->setContainer($container);

        try {
            $bundle->boot();
            self::assertTrue($container->isCompiled());
            self::assertSame('ZanCommonBundle', $bundle->getName());
            self::assertSame('Zan\\CommonBundle', $bundle->getNamespace());
            self::assertSame(realpath(__DIR__ . '/../../src'), $bundle->getPath());
        } finally {
            $bundle->shutdown();
            $bundle->setContainer(null);
        }
    }
}
