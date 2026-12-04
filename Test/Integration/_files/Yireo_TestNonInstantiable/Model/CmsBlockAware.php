<?php
declare(strict_types=1);

namespace Yireo\TestNonInstantiable\Model;

use Magento\Cms\Api\Data\BlockInterface;

trait CmsBlockAware
{
    public function getBlockTitle(BlockInterface $block): string
    {
        return (string)$block->getTitle();
    }
}
