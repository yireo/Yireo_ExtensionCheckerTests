<?php declare(strict_types=1);

namespace Yireo\ExtensionCheckerTests\Test\Unit\Composer;

use Magento\Framework\Filesystem\DriverPool;
use Magento\Framework\Filesystem\File\ReadFactory;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Yireo\ExtensionChecker\Composer\ComposerFile;

class ComposerFileTest extends TestCase
{
    public function testGetName()
    {
        $this->assertSame('yireo/test1', $this->getComposerFile('Yireo_Test1')->getName());
    }

    public function testGetRequirementsMergesRequireAndRequireDev()
    {
        $this->assertSame([
            'magento/framework' => '^103.0',
            'magento/module-cms' => '^104.0',
            'magento/module-customer' => '^103.0',
        ], $this->getComposerFile('Yireo_Test4')->getRequirements());
    }

    public function testGetLicense()
    {
        $this->assertSame('Unknown-License', $this->getComposerFile('Yireo_Test3')->get('license'));
    }

    public function testMissingLicenseThrowsException()
    {
        $this->expectException(RuntimeException::class);
        $this->getComposerFile('Yireo_Test5')->get('license');
    }

    public function testMissingNameThrowsException()
    {
        $this->expectException(RuntimeException::class);
        $this->getComposerFile('Yireo_Test5')->getName();
    }

    private function getComposerFile(string $moduleName): ComposerFile
    {
        return new ComposerFile(
            new ReadFactory(new DriverPool()),
            new Json(),
            dirname(__DIR__, 2) . '/Integration/_modules/' . $moduleName . '/composer.json'
        );
    }
}
