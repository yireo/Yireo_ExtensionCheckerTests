<?php declare(strict_types=1);

namespace Yireo\ExtensionCheckerTests\Test\Integration\Scan;

use Magento\Framework\App\ObjectManager;
use Magento\TestFramework\Fixture\ComponentsDir;
use PHPUnit\Framework\TestCase;
use Yireo\ExtensionChecker\ComponentDetector\ComponentDetectorList;
use Yireo\ExtensionChecker\Message\MessageGroupLabels;
use Yireo\ExtensionChecker\Scan\ScanModuleXmlDependencies;
use Yireo\ExtensionCheckerTests\Test\Integration\Behaviour\FixtureModules;

#[ComponentsDir('../../../../vendor/yireo/module-extension-checker-tests/Test/Integration/_modules')]
class ScanModuleXmlDependenciesTest extends TestCase
{
    use FixtureModules;

    public function testDeclaredDependencyIsNotReported()
    {
        $this->scan('Yireo_Test1');
        $this->assertMessages([], $this->getMessages());
    }

    public function testMissingDependencyIsReported()
    {
        $this->scan('Yireo_Test2');
        $this->assertMessages([[
            'group' => MessageGroupLabels::GROUP_MISSING_MODULEXML_DEP,
            'message' => 'Module "Magento_Customer" has no module.xml entry',
            'module' => 'Yireo_Test2',
        ]], $this->getMessages());
    }

    public function testEntriesAfterWhitelistedModuleAreChecked()
    {
        $this->scan('Yireo_Test3');
        $this->assertSame(
            ['Module "Magento_Cms" is possibly not needed in module.xml', 'Module "Yireo_Test5" is possibly not needed in module.xml'],
            array_column($this->getMessages(), 'message')
        );
    }

    public function testIgnoredEntryIsNotReportedWithoutComponents()
    {
        ObjectManager::getInstance()->get(ScanModuleXmlDependencies::class)->scan('Yireo_Test4', []);
        $this->assertMessages([], $this->getMessages());
    }

    public function testIgnoredAndDevComponentsAreNotReported()
    {
        $this->scan('Yireo_Test4');
        $this->assertMessages([], $this->getMessages());
    }

    private function scan(string $moduleName): void
    {
        $components = ObjectManager::getInstance()->get(ComponentDetectorList::class)
            ->getComponentsByModuleName($moduleName);
        ObjectManager::getInstance()->get(ScanModuleXmlDependencies::class)->scan($moduleName, $components);
    }
}
