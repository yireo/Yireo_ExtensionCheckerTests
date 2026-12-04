<?php declare(strict_types=1);

namespace Yireo\ExtensionCheckerTests\Test\Integration\Scenario;

use Magento\Framework\App\ObjectManager;
use PHPUnit\Framework\TestCase;
use Yireo\ExtensionChecker\Config\RuntimeConfig;
use Yireo\ExtensionChecker\Message\MessageGroupLabels;
use Yireo\ExtensionCheckerTests\Test\Integration\Behaviour\FixtureModules;

class PhpCodeScenarioTest extends TestCase
{
    use FixtureModules;

    public function testCommandCalledByNameIsDetected()
    {
        $this->assertMessages([
            $this->message(
                MessageGroupLabels::GROUP_MISSING_MODULEXML_DEP,
                'Module "Magento_Backend" has no module.xml entry',
                'Yireo_TestCliCommand'
            ),
            $this->message(
                MessageGroupLabels::GROUP_MISSING_COMPOSER_DEP,
                'No composer dependency found for "' . $this->getCorePackageName('module-backend') . '"',
                'Yireo_TestCliCommand'
            ),
        ], $this->scanModule('Yireo_TestCliCommand'));
    }

    public function testPhpExtensionsAreDetected()
    {
        $this->assertMessages([
            $this->message(MessageGroupLabels::GROUP_MISSING_COMPOSER_DEP, 'No composer dependency found for "ext-bcmath"', 'Yireo_TestPhpExtensions'),
            $this->message(MessageGroupLabels::GROUP_MISSING_COMPOSER_DEP, 'No composer dependency found for "ext-json"', 'Yireo_TestPhpExtensions'),
        ], $this->scanModule('Yireo_TestPhpExtensions'));
    }

    public function testLibraryAndGeneratedFactoryAreDetected()
    {
        $this->assertMessages([
            $this->message(MessageGroupLabels::GROUP_MISSING_COMPOSER_DEP, 'No composer dependency found for "psr/log"', 'Yireo_TestLibraryDependencies'),
        ], $this->scanModule('Yireo_TestLibraryDependencies'));
    }

    public function testDependencyOnUninstalledThirdPartyModule()
    {
        $this->assertMessages([
            $this->message(MessageGroupLabels::GROUP_MISSING_MODULEXML_DEP, 'Module "Yireo_Test1" has no module.xml entry', 'Yireo_TestCrossVendor'),
            $this->message(MessageGroupLabels::GROUP_MISSING_COMPOSER_DEP, 'No composer dependency found for "yireo/test1"', 'Yireo_TestCrossVendor'),
        ], $this->scanModule('Yireo_TestCrossVendor'));

        foreach ($this->getMessageBucket()->getMessages() as $message) {
            $this->assertStringNotContainsString('Perhaps use', $message->getSuggestion());
        }
    }

    public function testAbstractClassTraitEnumAndInterfaceAreInspected()
    {
        $this->assertMessages([], $this->scanModule('Yireo_TestNonInstantiable'));
    }

    public function testUsageOfDeprecatedCoreClassIsReported()
    {
        $this->assertMessages([
            $this->message(
                MessageGroupLabels::GROUP_PHP_DEPRECATED,
                'Usage of class "Magento\Framework\Registry" is deprecated',
                'Yireo_TestDeprecatedUsage'
            ),
        ], $this->scanModule('Yireo_TestDeprecatedUsage'));
    }

    public function testUsageOfDeprecatedCoreClassIsHidden()
    {
        ObjectManager::getInstance()->get(RuntimeConfig::class)->setHideDeprecated(true);
        $this->assertMessages([], $this->scanModule('Yireo_TestDeprecatedUsage'));
    }
}
