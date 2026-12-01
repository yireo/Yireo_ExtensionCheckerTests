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

trait FixtureModules
{
    private static array $fixtureModules = ['Yireo_Test1', 'Yireo_Test2', 'Yireo_Test3', 'Yireo_Test4', 'Yireo_Test5'];

    private ?array $originalComponentPaths = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalComponentPaths = $this->getComponentPathsProperty()->getValue();

        foreach (self::$fixtureModules as $moduleName) {
            [$vendor, $module] = explode('_', $moduleName);
            if ($this->getFixtureModulePath($moduleName) === '') {
                ComponentRegistrar::register(
                    ComponentRegistrar::MODULE,
                    $moduleName,
                    dirname(__DIR__) . '/_files/' . $moduleName
                );
            }

            $modulePath = $this->getFixtureModulePath($moduleName);
            $this->assertNotEmpty($modulePath, 'Fixture module "' . $moduleName . '" is not registered');
            AutoloaderRegistry::getAutoloader()->addPsr4($vendor . '\\' . $module . '\\', $modulePath . '/');
        }

        $this->writeLicenseListCache(['OSL-3.0', 'MIT']);
        $this->getMessageBucket()->clean();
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
