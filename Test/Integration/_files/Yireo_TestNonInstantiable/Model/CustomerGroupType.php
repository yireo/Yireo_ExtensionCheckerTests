<?php
declare(strict_types=1);

namespace Yireo\TestNonInstantiable\Model;

use Magento\Customer\Api\Data\GroupInterface;

enum CustomerGroupType: string
{
    case Guest = 'guest';
    case Member = 'member';

    public static function fromGroup(GroupInterface $group): self
    {
        return (int)$group->getId() === 0 ? self::Guest : self::Member;
    }
}
