<?php
declare(strict_types=1);

namespace Yireo\TestPhpExtensions\Model;

class PriceCalculator
{
    public function add(string $first, string $second): string
    {
        return bcadd($first, $second, 2);
    }

    public function export(string $first, string $second): string
    {
        return (string)json_encode(['total' => $this->add($first, $second)]);
    }
}
