<?php declare(strict_types=1);

namespace Yireo\ExtensionCheckerTests\Test\Integration\Component;

use Magento\Framework\App\ObjectManager;
use Magento\TestFramework\Fixture\ComponentsDir;
use PHPUnit\Framework\TestCase;
use Yireo\ExtensionChecker\Component\ComponentFactory;
use Yireo\ExtensionCheckerTests\Test\Integration\Behaviour\FixtureModules;

#[ComponentsDir('../../../../vendor/yireo/module-extension-checker-tests/Test/Integration/_modules')]
class ComponentFactoryTest extends TestCase
{
    use FixtureModules;

    public function testCreateByModuleNameReadsComposerName()
    {
        $component = $this->getComponentFactory()->createByModuleName('Yireo_Test1', true);

        $this->assertSame('Yireo_Test1', $component->getComponentName());
        $this->assertSame('yireo/test1', $component->getPackageName());
        $this->assertTrue($component->isHardRequirement());
    }

    public function testCreateByModuleNameWithoutComposerName()
    {
        $component = $this->getComponentFactory()->createByModuleName('Yireo_Test5');

        $this->assertSame('Yireo_Test5', $component->getComponentName());
        $this->assertSame('', $component->getPackageName());
    }

    private function getComponentFactory(): ComponentFactory
    {
        return ObjectManager::getInstance()->create(ComponentFactory::class);
    }
}
