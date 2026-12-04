<?php declare(strict_types=1);

namespace Yireo\ExtensionCheckerTests\Test\Integration\Scenario;

use Magento\Framework\App\ObjectManager;
use PHPUnit\Framework\TestCase;
use Yireo\ExtensionChecker\ComponentDetector\ComponentDetectorList;
use Yireo\ExtensionChecker\Message\MessageGroupLabels;
use Yireo\ExtensionCheckerTests\Test\Integration\Behaviour\FixtureModules;

class BackendScenarioTest extends TestCase
{
    use FixtureModules;

    public function testAdminConfigurationModuleWithDeclaredDependencies()
    {
        $this->assertMessages([], $this->scanModule('Yireo_TestAdminConfig'));
    }

    public function testDataPatchAndDbSchemaRequireStore()
    {
        $this->assertMessages([
            $this->message(
                MessageGroupLabels::GROUP_MISSING_MODULEXML_DEP,
                'Module "Magento_Store" has no module.xml entry',
                'Yireo_TestDataPatch'
            ),
            $this->message(
                MessageGroupLabels::GROUP_MISSING_COMPOSER_DEP,
                'No composer dependency found for "' . $this->getCorePackageName('module-store') . '"',
                'Yireo_TestDataPatch'
            ),
        ], $this->scanModule('Yireo_TestDataPatch'));
    }

    public function testPluginProxyAndExtensionAttributesAreDetected()
    {
        $moduleName = 'Yireo_TestDiIntegration';
        $this->assertMessages([
            $this->message(MessageGroupLabels::GROUP_MISSING_MODULEXML_DEP, 'Module "Magento_Catalog" has no module.xml entry', $moduleName),
            $this->message(MessageGroupLabels::GROUP_MISSING_MODULEXML_DEP, 'Module "Magento_Sales" has no module.xml entry', $moduleName),
            $this->message(
                MessageGroupLabels::GROUP_MISSING_COMPOSER_DEP,
                'No composer dependency found for "' . $this->getCorePackageName('module-catalog') . '"',
                $moduleName
            ),
            $this->message(
                MessageGroupLabels::GROUP_MISSING_COMPOSER_DEP,
                'No composer dependency found for "' . $this->getCorePackageName('module-sales') . '"',
                $moduleName
            ),
        ], $this->scanModule($moduleName));
    }

    public function testGraphQlSchemaIsASoftDependency()
    {
        $this->assertMessages([], $this->scanModule('Yireo_TestGraphQl'));

        $components = ObjectManager::getInstance()->get(ComponentDetectorList::class)
            ->getComponentsByModuleName('Yireo_TestGraphQl');
        $graphQlComponents = array_values(array_filter(
            $components,
            fn ($component) => $component->getComponentName() === 'Magento_GraphQl'
        ));

        $this->assertCount(1, $graphQlComponents);
        $this->assertTrue($graphQlComponents[0]->isSoftRequirement());
    }
}
