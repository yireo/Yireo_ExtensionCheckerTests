<?php declare(strict_types=1);

namespace Yireo\ExtensionCheckerTests\Test\Integration\Scan;

use Magento\Framework\App\ObjectManager;
use Magento\TestFramework\Fixture\ComponentsDir;
use PHPUnit\Framework\TestCase;
use Yireo\ExtensionChecker\ComponentDetector\ComponentDetectorList;
use Yireo\ExtensionChecker\Message\MessageGroupLabels;
use Yireo\ExtensionChecker\Scan\ScanComposerRequirements;
use Yireo\ExtensionCheckerTests\Test\Integration\Behaviour\FixtureModules;

#[ComponentsDir('../../../../vendor/yireo/module-extension-checker-tests/Test/Integration/_modules')]
class ScanComposerRequirementsTest extends TestCase
{
    use FixtureModules;

    public function testRequiredPackagesAreAccepted()
    {
        $this->scan('Yireo_Test1');
        $this->assertMessages([], $this->getMessages());
    }

    public function testMissingPackageIsReported()
    {
        $this->scan('Yireo_Test2');
        $this->assertMessages([[
            'group' => MessageGroupLabels::GROUP_MISSING_COMPOSER_DEP,
            'message' => 'No composer dependency found for "' . $this->getCorePackageName('module-customer') . '"',
            'module' => 'Yireo_Test2',
        ]], $this->getMessages());
    }

    public function testNeedlessWildcardAndPhpRequirementsAreReported()
    {
        $this->scan('Yireo_Test3');
        $this->assertMessages([
            [
                'group' => MessageGroupLabels::GROUP_UNNECESSARY_COMPOSER_DEP,
                'message' => 'Composer requirement "magento/module-cms" possibly not needed',
                'module' => 'Yireo_Test3',
            ],
            [
                'group' => MessageGroupLabels::GROUP_WILDCARD_VERSION,
                'message' => 'Composer requirement "magento/framework" set to wildcard version',
                'module' => 'Yireo_Test3',
            ],
            [
                'group' => MessageGroupLabels::GROUP_UNMET_REQUIREMENT,
                'message' => 'Required PHP version ">=99.0" does not match your current PHP version ' . phpversion(),
                'module' => 'Yireo_Test3',
            ],
        ], $this->getMessages());
    }

    public function testIgnoredAndDevPackagesAreAccepted()
    {
        $this->scan('Yireo_Test4');
        $this->assertMessages([], $this->getMessages());
    }

    public function testMissingDevPackageIsMarkedAsRequireDev()
    {
        $this->scan('Yireo_Test2', 'Yireo_Test4');

        $this->assertContains([
            'group' => MessageGroupLabels::GROUP_MISSING_COMPOSER_DEP,
            'message' => 'No composer dependency found for "' . $this->getCorePackageName('module-customer') . '" (require-dev)',
            'module' => 'Yireo_Test2',
        ], $this->getMessages());
    }

    private function scan(string $moduleName, ?string $componentModuleName = null): void
    {
        $components = ObjectManager::getInstance()->get(ComponentDetectorList::class)
            ->getComponentsByModuleName($componentModuleName ?? $moduleName);
        ObjectManager::getInstance()->get(ScanComposerRequirements::class)->scan($moduleName, $components);
    }
}
