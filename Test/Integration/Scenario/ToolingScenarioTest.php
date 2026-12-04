<?php declare(strict_types=1);

namespace Yireo\ExtensionCheckerTests\Test\Integration\Scenario;

use Magento\Framework\App\ObjectManager;
use PHPUnit\Framework\TestCase;
use Yireo\ExtensionChecker\Component\Component;
use Yireo\ExtensionChecker\ComponentDetector\ComponentDetectorList;
use Yireo\ExtensionChecker\Message\MessageGroupLabels;
use Yireo\ExtensionCheckerTests\Test\Integration\Behaviour\FixtureModules;

class ToolingScenarioTest extends TestCase
{
    use FixtureModules;

    public function testTestFixturesAndMftfAreSkipped()
    {
        $this->assertMessages([
            $this->message(
                MessageGroupLabels::GROUP_WILDCARD_VERSION,
                'Composer requirement "phpunit/phpunit" set to wildcard version',
                'Yireo_TestUnitTests'
            ),
        ], $this->scanModule('Yireo_TestUnitTests'));

        $components = $this->getComponents('Yireo_TestUnitTests');
        $this->assertArrayNotHasKey('Magento_Sales', $components);
        $this->assertTrue($components['phpunit/phpunit']->isDevRequirement());
    }

    public function testComponentsAreIgnoredByPackageName()
    {
        $this->assertMessages([], $this->scanModule('Yireo_TestIgnoreByPackage'));
    }

    public function testInvalidCheckerConfigurationIsIgnored()
    {
        $moduleName = 'Yireo_TestInvalidCheckerConfig';
        $this->assertMessages([
            $this->message(MessageGroupLabels::GROUP_MISSING_MODULEXML_DEP, 'Module "Magento_Customer" has no module.xml entry', $moduleName),
            $this->message(
                MessageGroupLabels::GROUP_MISSING_COMPOSER_DEP,
                'No composer dependency found for "' . $this->getCorePackageName('module-customer') . '"',
                $moduleName
            ),
        ], $this->scanModule($moduleName));
    }

    public function testSymlinkedModuleFolder()
    {
        $temporaryFolder = sys_get_temp_dir() . '/yireo-extension-checker-' . uniqid();
        mkdir($temporaryFolder);
        $modulePath = $temporaryFolder . '/Yireo_TestSymlinked';
        symlink($this->getFixtureFolder() . '/Yireo_TestSymlinked', $modulePath);

        try {
            $this->registerFixtureModule('Yireo_TestSymlinked', $modulePath);
            $this->assertMessages([], $this->scanModule('Yireo_TestSymlinked'));

            $components = $this->getComponents('Yireo_TestSymlinked');
            $this->assertFalse($components['Magento_Store']->isDevRequirement());
            $this->assertTrue($components['Magento_Customer']->isDevRequirement());
        } finally {
            unlink($modulePath);
            rmdir($temporaryFolder);
        }
    }

    /**
     * @return Component[]
     */
    private function getComponents(string $moduleName): array
    {
        $components = [];
        foreach (ObjectManager::getInstance()->get(ComponentDetectorList::class)->getComponentsByModuleName($moduleName) as $component) {
            $components[$component->getComponentName()] = $component;
        }

        return $components;
    }
}
