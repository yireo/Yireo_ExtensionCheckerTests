<?php declare(strict_types=1);

namespace Yireo\ExtensionCheckerTests\Test\Integration\Scan;

use Magento\Framework\App\ObjectManager;
use Magento\TestFramework\Fixture\ComponentsDir;
use PHPUnit\Framework\TestCase;
use Yireo\ExtensionChecker\Message\MessageGroupLabels;
use Yireo\ExtensionChecker\Scan\ScanDeprecatedClasses;
use Yireo\ExtensionCheckerTests\Test\Integration\Behaviour\FixtureModules;

#[ComponentsDir('../../../../vendor/yireo/module-extension-checker-tests/Test/Integration/_modules')]
class ScanDeprecatedClassesTest extends TestCase
{
    use FixtureModules;

    public function testDeprecatedClassIsReported()
    {
        ObjectManager::getInstance()->get(ScanDeprecatedClasses::class)->scan('Yireo_Test5');
        $this->assertMessages([[
            'group' => MessageGroupLabels::GROUP_PHP_DEPRECATED,
            'message' => 'Usage of class "Yireo\Test5\Model\LegacyGreeter" is deprecated',
            'module' => 'Yireo_Test5',
        ]], $this->getMessages());
    }

    public function testModuleWithoutDeprecatedClassesIsNotReported()
    {
        ObjectManager::getInstance()->get(ScanDeprecatedClasses::class)->scan('Yireo_Test1');
        $this->assertMessages([], $this->getMessages());
    }
}
