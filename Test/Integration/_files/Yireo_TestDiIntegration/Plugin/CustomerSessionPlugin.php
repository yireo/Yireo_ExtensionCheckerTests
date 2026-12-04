<?php
declare(strict_types=1);

namespace Yireo\TestDiIntegration\Plugin;

class CustomerSessionPlugin
{
    public function afterIsLoggedIn(\Magento\Customer\Model\Session $subject, bool $result): bool
    {
        return $result;
    }
}
