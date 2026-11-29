<?php declare(strict_types=1);

namespace Yireo\ExtensionCheckerTests\Test\Integration\Scan;

use InvalidArgumentException;
use Magento\Framework\App\ObjectManager;
use Magento\TestFramework\Fixture\ComponentsDir;
use PHPUnit\Framework\TestCase;
use Yireo\ExtensionChecker\Config\RuntimeConfig;
use Yireo\ExtensionChecker\Message\MessageGroupLabels;
use Yireo\ExtensionChecker\Scan\Scan;
use Yireo\ExtensionCheckerTests\Test\Integration\Behaviour\FixtureModules;

#[ComponentsDir('../../../../vendor/yireo/module-extension-checker-tests/Test/Integration/_modules')]
class ScanTest extends TestCase
{
    use FixtureModules;

    public function testCleanModuleHasNoMessages()
    {
        $this->getScan()->scan('Yireo_Test1', '');
        $this->assertMessages([], $this->getMessages());
    }

    public function testMissingDependenciesAreReported()
    {
        $this->getScan()->scan('Yireo_Test2', '');
        $this->assertMessages([
            [
                'group' => MessageGroupLabels::GROUP_MISSING_MODULEXML_DEP,
                'message' => 'Module "Magento_Customer" has no module.xml entry',
                'module' => 'Yireo_Test2',
            ],
            [
                'group' => MessageGroupLabels::GROUP_MISSING_COMPOSER_DEP,
                'message' => 'No composer dependency found for "' . $this->getCorePackageName('module-customer') . '"',
                'module' => 'Yireo_Test2',
            ],
        ], $this->getMessages());
    }

    public function testNeedlessAndInvalidRequirementsAreReported()
    {
        $this->getScan()->scan('Yireo_Test3', '');
        $this->assertMessages($this->getExpectedTest3Messages(), $this->getMessages());
    }

    public function testScanByPathDeterminesModuleName()
    {
        $this->getScan()->scan('', $this->getFixtureModulePath('Yireo_Test3'));
        $this->assertMessages($this->getExpectedTest3Messages(), $this->getMessages());
    }

    public function testIgnoredComponentsAreNotReported()
    {
        $this->getScan()->scan('Yireo_Test4', '');
        $this->assertMessages([], $this->getMessages());
    }

    public function testDeprecatedClassAndMissingLicenseAreReported()
    {
        $this->getScan()->scan('Yireo_Test5', '');
        $this->assertMessages($this->getExpectedTest5Messages(), $this->getMessages());
    }

    public function testUnknownModuleThrowsException()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Module "Yireo_Unknown" is unknown');
        $this->getScan()->scan('Yireo_Unknown', '');
    }

    public function testHideNeedless()
    {
        $this->getRuntimeConfig()->setHideNeedless(true);
        $this->getScan()->scan('Yireo_Test3', '');

        $groups = array_column($this->getMessages(), 'group');
        $this->assertNotContains(MessageGroupLabels::GROUP_UNNECESSARY_MODULEXML_DEP, $groups);
        $this->assertNotContains(MessageGroupLabels::GROUP_UNNECESSARY_COMPOSER_DEP, $groups);
        $this->assertContains(MessageGroupLabels::GROUP_WILDCARD_VERSION, $groups);
    }

    public function testHideDeprecated()
    {
        $this->getRuntimeConfig()->setHideDeprecated(true);
        $this->getScan()->scan('Yireo_Test5', '');

        $this->assertNotContains(MessageGroupLabels::GROUP_PHP_DEPRECATED, array_column($this->getMessages(), 'group'));
    }

    public function testSkipLicenseCheck()
    {
        $this->getRuntimeConfig()->setSkipLicenseCheck(true);
        $this->getScan()->scan('Yireo_Test3', '');

        $this->assertNotContains(MessageGroupLabels::GROUP_COMPOSER_ISSUES, array_column($this->getMessages(), 'group'));
    }

    private function getExpectedTest3Messages(): array
    {
        return [
            [
                'group' => MessageGroupLabels::GROUP_UNNECESSARY_MODULEXML_DEP,
                'message' => 'Module "Magento_Cms" is possibly not needed in module.xml',
                'module' => 'Yireo_Test3',
            ],
            [
                'group' => MessageGroupLabels::GROUP_UNNECESSARY_MODULEXML_DEP,
                'message' => 'Module "Yireo_Test5" is possibly not needed in module.xml',
                'module' => 'Yireo_Test3',
            ],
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
            [
                'group' => MessageGroupLabels::GROUP_COMPOSER_ISSUES,
                'message' => 'Composer file mentions unsupported license: Unknown-License',
                'module' => 'Yireo_Test3',
            ],
        ];
    }

    private function getExpectedTest5Messages(): array
    {
        return [
            [
                'group' => MessageGroupLabels::GROUP_PHP_DEPRECATED,
                'message' => 'Usage of class "Yireo\Test5\Model\LegacyGreeter" is deprecated',
                'module' => 'Yireo_Test5',
            ],
            [
                'group' => MessageGroupLabels::GROUP_COMPOSER_ISSUES,
                'message' => 'Composer file mentions an invalid license',
                'module' => 'Yireo_Test5',
            ],
        ];
    }

    private function getScan(): Scan
    {
        return ObjectManager::getInstance()->get(Scan::class);
    }

    private function getRuntimeConfig(): RuntimeConfig
    {
        return ObjectManager::getInstance()->get(RuntimeConfig::class);
    }
}
