<?php declare(strict_types=1);

namespace Yireo\ExtensionCheckerTests\Test\Integration\Scenario;

use Magento\Framework\App\ObjectManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\ExtensionChecker\Component\ComponentFactory;
use Yireo\ExtensionChecker\Console\Command\ScanCommand;
use Yireo\ExtensionChecker\Message\MessageGroupLabels;
use Yireo\ExtensionCheckerTests\Test\Integration\Behaviour\FixtureModules;

class ComposerScenarioTest extends TestCase
{
    use FixtureModules;

    public function testMageOsPackageNamesAreAccepted()
    {
        $this->assertMessages([], $this->scanModule('Yireo_TestMageOsPackages'));
    }

    public function testComposerFileInParentFolderIsUsed()
    {
        $this->assertMessages([], $this->scanModule('Yireo_TestSrcLayout'));

        $component = ObjectManager::getInstance()->create(ComponentFactory::class)
            ->createByModuleName('Yireo_TestSrcLayout');
        $this->assertSame('yireo/test-src-layout', $component->getPackageName());
    }

    public function testMissingComposerFileIsReportedWithoutAbortingTheScan()
    {
        $this->assertMessages([
            $this->message(
                MessageGroupLabels::GROUP_MISSING_MODULEXML_DEP,
                'Module "Magento_Customer" has no module.xml entry',
                'Yireo_TestNoComposerJson'
            ),
            $this->message(
                MessageGroupLabels::GROUP_COMPOSER_ISSUES,
                'No composer.json found for this module',
                'Yireo_TestNoComposerJson'
            ),
        ], $this->scanModule('Yireo_TestNoComposerJson'));
    }

    public function testScanCommandContinuesAfterModuleWithoutComposerFile()
    {
        $commandTester = new CommandTester(ObjectManager::getInstance()->get(ScanCommand::class));
        $commandTester->execute(['--module' => 'Yireo_TestNoComposerJson,Yireo_Test2', '--format' => 'json']);

        $this->assertSame(1, $commandTester->getStatusCode());
        $messages = json_decode($commandTester->getDisplay(), true);
        $this->assertIsArray($messages, $commandTester->getDisplay());
        $this->assertSame(
            ['Yireo_Test2', 'Yireo_TestNoComposerJson'],
            $this->sortedUnique(array_column($messages, 'module'))
        );
    }

    public function testBrokenComposerFileIsReportedOnce()
    {
        $messages = $this->scanModule('Yireo_TestBrokenComposerJson');

        $this->assertMessages([
            $this->message(
                MessageGroupLabels::GROUP_COMPOSER_ISSUES,
                'Composer file could not be parsed',
                'Yireo_TestBrokenComposerJson'
            ),
        ], $messages);
    }

    public function testRequirementsOfUninstalledPackagesAreReportedAsNeedless()
    {
        $this->assertMessages([
            $this->message(
                MessageGroupLabels::GROUP_UNNECESSARY_MODULEXML_DEP,
                'Module "Acme_Removed" is possibly not needed in module.xml',
                'Yireo_TestStaleDependencies'
            ),
            $this->message(
                MessageGroupLabels::GROUP_UNNECESSARY_COMPOSER_DEP,
                'Composer requirement "acme/module-removed" possibly not needed',
                'Yireo_TestStaleDependencies'
            ),
        ], $this->scanModule('Yireo_TestStaleDependencies'));
    }

    private function sortedUnique(array $values): array
    {
        $values = array_values(array_unique($values));
        sort($values);
        return $values;
    }
}
