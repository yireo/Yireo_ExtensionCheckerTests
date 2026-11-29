<?php declare(strict_types=1);

namespace Yireo\ExtensionCheckerTests\Test\Integration\Scan;

use GuzzleHttp\Client;
use GuzzleHttp\ClientFactory;
use GuzzleHttp\Exception\TransferException;
use Magento\Framework\App\ObjectManager;
use Magento\TestFramework\Fixture\ComponentsDir;
use PHPUnit\Framework\TestCase;
use Yireo\ExtensionChecker\Message\MessageGroupLabels;
use Yireo\ExtensionChecker\Scan\ScanComposerFile;
use Yireo\ExtensionChecker\Util\CacheFile;
use Yireo\ExtensionCheckerTests\Test\Integration\Behaviour\FixtureModules;

#[ComponentsDir('../../../../vendor/yireo/module-extension-checker-tests/Test/Integration/_modules')]
class ScanComposerFileTest extends TestCase
{
    use FixtureModules;

    public function testKnownLicenseIsAccepted()
    {
        $this->getScanComposerFile()->scan('Yireo_Test1');
        $this->assertMessages([], $this->getMessages());
    }

    public function testUnknownLicenseIsReported()
    {
        $this->getScanComposerFile()->scan('Yireo_Test3');
        $this->assertMessages([[
            'group' => MessageGroupLabels::GROUP_COMPOSER_ISSUES,
            'message' => 'Composer file mentions unsupported license: Unknown-License',
            'module' => 'Yireo_Test3',
        ]], $this->getMessages());
    }

    public function testMissingLicenseIsReported()
    {
        $this->getScanComposerFile()->scan('Yireo_Test5');
        $this->assertMessages([[
            'group' => MessageGroupLabels::GROUP_COMPOSER_ISSUES,
            'message' => 'Composer file mentions an invalid license',
            'module' => 'Yireo_Test5',
        ]], $this->getMessages());
    }

    public function testLicenseCheckIsSkippedWhenLicenseListIsUnavailable()
    {
        $client = $this->createMock(Client::class);
        $client->method('get')->willThrowException(new TransferException('Connection refused'));
        $clientFactory = $this->createMock(ClientFactory::class);
        $clientFactory->method('create')->willReturn($client);
        $cacheFile = $this->createMock(CacheFile::class);
        $cacheFile->method('read')->willReturn(null);

        $this->getScanComposerFile(['clientFactory' => $clientFactory, 'cacheFile' => $cacheFile])->scan('Yireo_Test3');

        $this->assertMessages([[
            'group' => MessageGroupLabels::GROUP_COMPOSER_ISSUES,
            'message' => 'Unable to fetch the SPDX license list, skipping license check',
            'module' => '',
        ]], $this->getMessages());
    }

    private function getScanComposerFile(array $arguments = []): ScanComposerFile
    {
        return ObjectManager::getInstance()->create(ScanComposerFile::class, $arguments);
    }
}
