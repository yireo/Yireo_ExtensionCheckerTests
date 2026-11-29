<?php declare(strict_types=1);

namespace Yireo\ExtensionCheckerTests\Test\Integration\ComponentDetector;

use Magento\Framework\App\ObjectManager;
use Magento\TestFramework\Fixture\ComponentsDir;
use PHPUnit\Framework\TestCase;
use Yireo\ExtensionChecker\Component\Component;
use Yireo\ExtensionChecker\ComponentDetector\ComponentDetectorList;
use Yireo\ExtensionCheckerTests\Test\Integration\Behaviour\FixtureModules;

#[ComponentsDir('../../../../vendor/yireo/module-extension-checker-tests/Test/Integration/_modules')]
class ComponentDetectorListTest extends TestCase
{
    use FixtureModules;

    public function testDetectsComponentFromPhpClass()
    {
        $components = $this->getComponents('Yireo_Test1');

        $this->assertSame(['Magento_Catalog', 'magento/framework'], array_keys($components));
        $this->assertTrue($components['Magento_Catalog']->isHardRequirement());
        $this->assertFalse($components['Magento_Catalog']->isDevRequirement());
    }

    public function testDetectsComponentsFromTemplateLayoutAndXml()
    {
        $components = $this->getComponents('Yireo_Test5');

        $this->assertSame(['Magento_Catalog', 'Magento_Cms', 'Magento_Theme', 'magento/framework'], array_keys($components));
        $this->assertTrue($components['Magento_Catalog']->isHardRequirement(), 'di.xml');
        $this->assertTrue($components['Magento_Theme']->isHardRequirement(), 'template');
        $this->assertFalse($components['Magento_Cms']->isHardRequirement(), 'layout');
        $this->assertArrayNotHasKey('Yireo_Test5', $components);
    }

    public function testComponentsInTestFolderAreDevRequirements()
    {
        $components = $this->getComponents('Yireo_Test4');

        $this->assertSame(['Magento_Catalog', 'Magento_Customer', 'magento/framework'], array_keys($components));
        $this->assertTrue($components['Magento_Customer']->isDevRequirement());
        $this->assertFalse($components['Magento_Catalog']->isDevRequirement());
    }

    public function testModuleWithoutCodeOnlyDependsOnFramework()
    {
        $this->assertSame(['magento/framework'], array_keys($this->getComponents('Yireo_Test3')));
    }

    /**
     * @return Component[]
     */
    private function getComponents(string $moduleName): array
    {
        $components = ObjectManager::getInstance()->get(ComponentDetectorList::class)
            ->getComponentsByModuleName($moduleName);

        $componentsByName = [];
        foreach ($components as $component) {
            $this->assertArrayNotHasKey($component->getComponentName(), $componentsByName, 'Duplicate component');
            $componentsByName[$component->getComponentName()] = $component;
        }

        ksort($componentsByName);
        return $componentsByName;
    }
}
