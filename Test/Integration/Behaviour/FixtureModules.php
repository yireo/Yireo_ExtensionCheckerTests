<?php declare(strict_types=1);

namespace Yireo\ExtensionCheckerTests\Test\Integration\Behaviour;

use Composer\InstalledVersions;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Autoload\AutoloaderRegistry;
use Magento\Framework\Component\ComponentRegistrar;
use ReflectionProperty;
use Yireo\ExtensionChecker\Config\RuntimeConfig;
use Yireo\ExtensionChecker\Message\Message;
use Yireo\ExtensionChecker\Message\MessageBucket;
use Yireo\ExtensionChecker\Message\MessageGroupLabels;
use Yireo\ExtensionChecker\Scan\Scan;

trait FixtureModules
{
    private static array $fixtureModules = [
        'Yireo_Test1' => 'Yireo_Test1',
        'Yireo_Test2' => 'Yireo_Test2',
        'Yireo_Test3' => 'Yireo_Test3',
        'Yireo_Test4' => 'Yireo_Test4',
        'Yireo_Test5' => 'Yireo_Test5',
        'Yireo_TestAdminConfig' => 'Yireo_TestAdminConfig',
        'Yireo_TestBrokenComposerJson' => 'Yireo_TestBrokenComposerJson',
        'Yireo_TestCliCommand' => 'Yireo_TestCliCommand',
        'Yireo_TestCrossVendor' => 'Yireo_TestCrossVendor',
        'Yireo_TestDataPatch' => 'Yireo_TestDataPatch',
        'Yireo_TestDeprecatedUsage' => 'Yireo_TestDeprecatedUsage',
        'Yireo_TestDiIntegration' => 'Yireo_TestDiIntegration',
        'Yireo_TestGraphQl' => 'Yireo_TestGraphQl',
        'Yireo_TestHyvaCompat' => 'Yireo_TestHyvaCompat',
        'Yireo_TestIgnoreByPackage' => 'Yireo_TestIgnoreByPackage',
        'Yireo_TestInvalidCheckerConfig' => 'Yireo_TestInvalidCheckerConfig',
        'Yireo_TestLibraryDependencies' => 'Yireo_TestLibraryDependencies',
        'Yireo_TestLumaFrontend' => 'Yireo_TestLumaFrontend',
        'Yireo_TestMageOsPackages' => 'Yireo_TestMageOsPackages',
        'Yireo_TestNoComposerJson' => 'Yireo_TestNoComposerJson',
        'Yireo_TestNonInstantiable' => 'Yireo_TestNonInstantiable',
        'Yireo_TestPhpExtensions' => 'Yireo_TestPhpExtensions',
        'Yireo_TestSrcLayout' => 'Yireo_TestSrcLayout/src',
        'Yireo_TestStaleDependencies' => 'Yireo_TestStaleDependencies',
        'Yireo_TestUnitTests' => 'Yireo_TestUnitTests',
    ];

    private ?array $originalComponentPaths = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalComponentPaths = $this->getComponentPathsProperty()->getValue();

        foreach (self::$fixtureModules as $moduleName => $relativePath) {
            $modulePath = $this->getFixtureModulePath($moduleName);
            $this->registerFixtureModule($moduleName, $modulePath ?: $this->getFixtureFolder() . '/' . $relativePath);
            $this->assertNotEmpty($this->getFixtureModulePath($moduleName), 'Fixture module "' . $moduleName . '" is not registered');
        }

        $this->writeLicenseListCache(['OSL-3.0', 'MIT']);
        $this->getMessageBucket()->clean();
    }

    private function scanModule(string $moduleName): array
    {
        ObjectManager::getInstance()->get(Scan::class)->scan($moduleName, '');
        return $this->getMessages();
    }

    private function message(string $group, string $message, string $module): array
    {
        return ['group' => $group, 'message' => $message, 'module' => $module];
    }

    private function getFixtureModuleNames(): array
    {
        return array_keys(self::$fixtureModules);
    }

    private function getFixtureFolder(): string
    {
        return dirname(__DIR__) . '/_files';
    }

    private function registerFixtureModule(string $moduleName, string $modulePath): void
    {
        [$vendor, $module] = explode('_', $moduleName);
        if ($this->getFixtureModulePath($moduleName) === '') {
            ComponentRegistrar::register(ComponentRegistrar::MODULE, $moduleName, $modulePath);
        }

        AutoloaderRegistry::getAutoloader()->addPsr4($vendor . '\\' . $module . '\\', $modulePath . '/');
    }

    protected function tearDown(): void
    {
        $this->getMessageBucket()->clean();
        ObjectManager::getInstance()->get(RuntimeConfig::class)
            ->setHideDeprecated(false)
            ->setHideNeedless(false)
            ->setSkipLicenseCheck(false)
            ->setVerbose(false);

        if ($this->originalComponentPaths !== null) {
            $this->getComponentPathsProperty()->setValue(null, $this->originalComponentPaths);
            $this->originalComponentPaths = null;
        }

        parent::tearDown();
    }

    private function getComponentPathsProperty(): ReflectionProperty
    {
        return new ReflectionProperty(ComponentRegistrar::class, 'paths');
    }

    private function getFixtureModulePath(string $moduleName): string
    {
        $componentRegistrar = ObjectManager::getInstance()->get(ComponentRegistrar::class);
        return (string)$componentRegistrar->getPath(ComponentRegistrar::MODULE, $moduleName);
    }

    private function getMessageBucket(): MessageBucket
    {
        return ObjectManager::getInstance()->get(MessageBucket::class);
    }

    /**
     * @return array<array{group: string, message: string, module: string}>
     */
    private function getMessages(): array
    {
        $messages = [];
        foreach ($this->getMessageBucket()->getMessages() as $message) {
            if ($message->getGroup() === MessageGroupLabels::GROUP_DEBUG) {
                continue;
            }

            $messages[] = $this->toMessageArray($message);
        }

        return $messages;
    }

    private function toMessageArray(Message $message): array
    {
        return [
            'group' => $message->getGroup(),
            'message' => $message->getMessage(),
            'module' => $message->getModule(),
        ];
    }

    private function assertMessages(array $expectedMessages, array $messages): void
    {
        $sort = function (array $messages): array {
            usort($messages, fn ($a, $b) => strcmp(implode('|', $a), implode('|', $b)));
            return $messages;
        };

        $this->assertSame($sort($expectedMessages), $sort($messages), var_export($messages, true));
    }

    private function getCorePackageName(string $package): string
    {
        foreach (['magento/' . $package, 'mage-os/' . $package] as $name) {
            if (InstalledVersions::isInstalled($name) && InstalledVersions::getInstallPath($name) !== null) {
                return $name;
            }
        }

        $this->fail('Core package "' . $package . '" is not installed');
    }

    private function writeLicenseListCache(array $licenses): void
    {
        $varFolder = ObjectManager::getInstance()->get(DirectoryList::class)->getPath(DirectoryList::VAR_DIR);
        $cacheFolder = $varFolder . '/yireo_extensionchecker';
        if (!is_dir($cacheFolder)) {
            mkdir($cacheFolder, 0777, true);
        }

        file_put_contents($cacheFolder . '/spdx-licenses-v3.29.0.json', json_encode($licenses));
    }
}
