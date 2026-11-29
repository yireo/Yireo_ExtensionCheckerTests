<?php declare(strict_types=1);

namespace Yireo\ExtensionCheckerTests\Test\Integration\Console\Command;

use Magento\Framework\App\ObjectManager;
use Magento\TestFramework\Fixture\ComponentsDir;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\ExtensionChecker\Console\Command\ScanCommand;
use Yireo\ExtensionChecker\Message\MessageGroupLabels;
use Yireo\ExtensionCheckerTests\Test\Integration\Behaviour\FixtureModules;

#[ComponentsDir('../../../../vendor/yireo/module-extension-checker-tests/Test/Integration/_modules')]
class ScanCommandTest extends TestCase
{
    use FixtureModules;

    public function testJsonOutputOfCleanModule()
    {
        $commandTester = $this->execute(['--module' => 'Yireo_Test1', '--format' => 'json']);

        $this->assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());
        $this->assertSame([], json_decode($commandTester->getDisplay(), true));
    }

    public function testJsonOutputOfModuleWithIssues()
    {
        $commandTester = $this->execute(['--module' => 'Yireo_Test2', '--format' => 'json']);

        $this->assertSame(1, $commandTester->getStatusCode());
        $messages = json_decode($commandTester->getDisplay(), true);
        $this->assertIsArray($messages, $commandTester->getDisplay());
        $this->assertSame(
            [MessageGroupLabels::GROUP_MISSING_MODULEXML_DEP, MessageGroupLabels::GROUP_MISSING_COMPOSER_DEP],
            array_column($messages, 'group')
        );
        $this->assertSame(['Yireo_Test2', 'Yireo_Test2'], array_column($messages, 'module'));
    }

    public function testMultipleModules()
    {
        $commandTester = $this->execute(['--module' => 'Yireo_Test1,Yireo_Test2', '--format' => 'json']);

        $messages = json_decode($commandTester->getDisplay(), true);
        $this->assertIsArray($messages, $commandTester->getDisplay());
        $this->assertSame(['Yireo_Test2'], array_values(array_unique(array_column($messages, 'module'))));
    }

    public function testTableOutput()
    {
        $commandTester = $this->execute(['--module' => 'Yireo_Test2']);

        $this->assertSame(1, $commandTester->getStatusCode());
        $this->assertStringContainsString('Module "Magento_Customer" has no module.xml entry', $commandTester->getDisplay());
    }

    public function testUnknownModuleFails()
    {
        $commandTester = $this->execute(['--module' => 'Yireo_Unknown']);

        $this->assertSame(1, $commandTester->getStatusCode());
        $this->assertStringContainsString('Module "Yireo_Unknown" is unknown', $commandTester->getDisplay());
    }

    private function execute(array $input): CommandTester
    {
        $commandTester = new CommandTester(ObjectManager::getInstance()->get(ScanCommand::class));
        $commandTester->execute($input);
        return $commandTester;
    }
}
