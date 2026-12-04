<?php declare(strict_types=1);

namespace Yireo\ExtensionCheckerTests\Test\Integration\Scenario;

use PHPUnit\Framework\TestCase;
use Yireo\ExtensionChecker\Message\MessageGroupLabels;
use Yireo\ExtensionCheckerTests\Test\Integration\Behaviour\FixtureModules;

class FrontendScenarioTest extends TestCase
{
    use FixtureModules;

    public function testLumaJavaScriptAndKnockoutTemplatesAreDetected()
    {
        $moduleName = 'Yireo_TestLumaFrontend';
        $expectedMessages = [];
        foreach (['Checkout' => 'module-checkout', 'Customer' => 'module-customer', 'Ui' => 'module-ui'] as $module => $package) {
            $expectedMessages[] = $this->message(
                MessageGroupLabels::GROUP_MISSING_MODULEXML_DEP,
                'Module "Magento_' . $module . '" has no module.xml entry',
                $moduleName
            );
            $expectedMessages[] = $this->message(
                MessageGroupLabels::GROUP_MISSING_COMPOSER_DEP,
                'No composer dependency found for "' . $this->getCorePackageName($package) . '"',
                $moduleName
            );
        }

        $this->assertMessages($expectedMessages, $this->scanModule($moduleName));
    }

    public function testHyvaCompatibilityModuleWithDeclaredDependencies()
    {
        $this->assertMessages([], $this->scanModule('Yireo_TestHyvaCompat'));
    }
}
