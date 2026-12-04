<?php
declare(strict_types=1);

namespace Yireo\TestInvalidCheckerConfig\Model;

use Magento\Customer\Api\CustomerRepositoryInterface;

class CustomerLoader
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
