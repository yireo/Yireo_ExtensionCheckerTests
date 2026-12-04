<?php
declare(strict_types=1);

namespace Yireo\TestDataPatch\Setup\Patch\Data;

use Magento\Cms\Api\BlockRepositoryInterface;
use Magento\Cms\Api\Data\BlockInterfaceFactory;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class AddCmsBlock implements DataPatchInterface
{
    public function __construct(
        private BlockRepositoryInterface $blockRepository,
        private BlockInterfaceFactory $blockFactory
    ) {
    }

    public function apply(): self
    {
        $block = $this->blockFactory->create();
        $block->setIdentifier('yireo_test_data_patch');
        $block->setTitle('Yireo Test Data Patch');
        $block->setContent('Hello');
        $this->blockRepository->save($block);

        return $this;
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}
