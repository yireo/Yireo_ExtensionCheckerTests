<?php declare(strict_types=1);

namespace Yireo\ExtensionCheckerTests\Test\Unit\Util;

use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Filesystem\Io\File;
use PHPUnit\Framework\TestCase;
use Yireo\ExtensionChecker\Exception\ModuleNotFoundException;
use Yireo\ExtensionChecker\Util\OtherModuleInfo;

class OtherModuleInfoTest extends TestCase
{
    public function testGetByPathReadsNameAndSequence()
    {
        $modulePath = $this->getFixturePath('Yireo_Test3');

        $this->assertSame([
            'path' => $modulePath,
            'name' => 'Yireo_Test3',
            'setup_version' => '',
            'sequence' => ['Magento_Store', 'Magento_Cms', 'Yireo_Test5'],
        ], $this->getOtherModuleInfo()->getByPath($modulePath));
    }

    public function testGetByNameOfModuleWithoutSequence()
    {
        $moduleInfo = $this->getOtherModuleInfo()->getByName('Yireo_Test2');

        $this->assertSame('Yireo_Test2', $moduleInfo['name']);
        $this->assertSame([], $moduleInfo['sequence']);
    }

    public function testGetByNameOfUnknownModule()
    {
        $this->expectException(ModuleNotFoundException::class);
        $this->getOtherModuleInfo()->getByName('Yireo_Unknown');
    }

    private function getOtherModuleInfo(): OtherModuleInfo
    {
        $componentRegistrar = $this->createMock(ComponentRegistrar::class);
        $componentRegistrar->method('getPath')->willReturnCallback(
            fn (string $type, string $moduleName) => str_starts_with($moduleName, 'Yireo_Test')
                ? $this->getFixturePath($moduleName)
                : null
        );

        return new OtherModuleInfo(new File(), $componentRegistrar);
    }

    private function getFixturePath(string $moduleName): string
    {
        return dirname(__DIR__, 2) . '/Integration/_modules/' . $moduleName;
    }
}
