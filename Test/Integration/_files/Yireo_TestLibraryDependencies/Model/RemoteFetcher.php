<?php
declare(strict_types=1);

namespace Yireo\TestLibraryDependencies\Model;

use GuzzleHttp\ClientFactory;
use Psr\Log\LoggerInterface;

class RemoteFetcher
{
    public function __construct(
        private ClientFactory $clientFactory,
        private LoggerInterface $logger
    ) {
    }

    public function fetch(string $url): string
    {
        $this->logger->info('Fetching ' . $url);
        return (string)$this->clientFactory->create()->get($url)->getBody();
    }
}
