<?php declare(strict_types=1);

namespace Yireo\ExtensionCheckerTests\Test\Integration\Util;

use Magento\Framework\App\ObjectManager;
use Magento\TestFramework\Fixture\ComponentsDir;
use PHPUnit\Framework\TestCase;
use Yireo\ExtensionChecker\Util\ModuleInfo;
use Yireo\ExtensionCheckerTests\Test\Integration\Behaviour\FixtureModules;

#[ComponentsDir('../../../../vendor/yireo/module-extension-checker-tests/Test/Integration/_modules')]
class ModuleInfoTest extends TestCase
{
    use FixtureModules;

    public function testFixtureModulesAreKnown()
    {
        foreach (['Yireo_Test1', 'Yireo_Test2', 'Yireo_Test3', 'Yireo_Test4', 'Yireo_Test5'] as $moduleName) {
            $this->assertTrue($this->getModuleInfo()->isKnown($moduleName), $moduleName);
        }

        $this->assertFalse($this->getModuleInfo()->isKnown('Yireo_Unknown'));
    }

    public function testGetModuleInfoOfDisabledModule()
    {
        $moduleInfo = $this->getModuleInfo()->getModuleInfo('Yireo_Test3');

        $this->assertSame('Yireo_Test3', $moduleInfo['name']);
        $this->assertSame(['Magento_Store', 'Magento_Cms', 'Yireo_Test5'], $moduleInfo['sequence']);
        $this->assertSame($this->getFixtureModulePath('Yireo_Test3'), $moduleInfo['path']);
    }

    public function testGetModuleFolder()
    {
        $modulePath = $this->getFixtureModulePath('Yireo_Test1');
        $this->assertSame($modulePath, $this->getModuleInfo()->getModuleFolder('Yireo_Test1'));
    }

    public function testGetModuleNameFromPath()
    {
        $modulePath = $this->getFixtureModulePath('Yireo_Test2');
        $this->assertSame('Yireo_Test2', $this->getModuleInfo()->getModuleNameFromPath($modulePath));
    }

    private function getModuleInfo(): ModuleInfo
    {
        return ObjectManager::getInstance()->get(ModuleInfo::class);
    }
}
