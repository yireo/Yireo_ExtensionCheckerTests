<?php
declare(strict_types=1);

namespace Yireo\TestSymlinked\Test\Integration;

use Magento\Customer\Api\CustomerRepositoryInterface;

class CustomerHelper
{
    public function __construct(
        private CustomerRepositoryInterface $customerRepository
    ) {
    }

    public function getCustomerRepository(): CustomerRepositoryInterface
    {
        return $this->customerRepository;
    }
}
