<?php
declare(strict_types=1);

namespace Yireo\TestUnitTests\Model;

class Greeter
{
    public function greet(string $name): string
    {
        return 'Hello ' . $name;
    }
}
