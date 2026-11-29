<?php declare(strict_types=1);

namespace Yireo\ExtensionCheckerTests\Test\Unit\Util;

use Magento\Framework\Component\ComponentRegistrar;
use PHPUnit\Framework\TestCase;
use Yireo\ExtensionChecker\Component\Component;
use Yireo\ExtensionChecker\Util\CheckerConfiguration;

class CheckerConfigurationTest extends TestCase
{
    public function testIgnoredComponentsAreReadFromConfigurationFile()
    {
        $this->assertSame(
            ['Magento_Cms', 'magento/module-cms', 'Magento_Catalog'],
            $this->getCheckerConfiguration()->getIgnoredComponents('Yireo_Test4')
        );
    }

    public function testModuleWithoutConfigurationFileIgnoresNothing()
    {
        $this->assertSame([], $this->getCheckerConfiguration()->getIgnoredComponents('Yireo_Test1'));
    }

    public function testIsIgnored()
    {
        $checkerConfiguration = $this->getCheckerConfiguration();

        $this->assertTrue($checkerConfiguration->isIgnored('Yireo_Test4', 'magento/module-cms'));
        $this->assertFalse($checkerConfiguration->isIgnored('Yireo_Test4', 'magento/module-customer'));
        $this->assertFalse($checkerConfiguration->isIgnored('Yireo_Test1', 'magento/module-cms'));
    }

    public function testIsComponentIgnoredByComponentNameOrPackageName()
    {
        $checkerConfiguration = $this->getCheckerConfiguration();

        $byComponentName = new Component('Magento_Catalog', 'module', 'mage-os/module-catalog', '', true);
        $byPackageName = new Component('Foo_Cms', 'module', 'magento/module-cms', '', true);
        $notIgnored = new Component('Magento_Customer', 'module', 'magento/module-customer', '', true);

        $this->assertTrue($checkerConfiguration->isComponentIgnored('Yireo_Test4', $byComponentName));
        $this->assertTrue($checkerConfiguration->isComponentIgnored('Yireo_Test4', $byPackageName));
        $this->assertFalse($checkerConfiguration->isComponentIgnored('Yireo_Test4', $notIgnored));
        $this->assertFalse($checkerConfiguration->isComponentIgnored('Yireo_Test1', $byComponentName));
    }

    private function getCheckerConfiguration(): CheckerConfiguration
    {
        $componentRegistrar = $this->createMock(ComponentRegistrar::class);
        $componentRegistrar->method('getPath')->willReturnCallback(
            fn (string $type, string $moduleName) => dirname(__DIR__, 2) . '/Integration/_modules/' . $moduleName
        );

        return new CheckerConfiguration($componentRegistrar);
    }
}
