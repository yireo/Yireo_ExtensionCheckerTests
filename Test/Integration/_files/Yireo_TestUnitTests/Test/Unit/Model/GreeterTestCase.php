<?php
declare(strict_types=1);

namespace Yireo\TestUnitTests\Test\Unit\Model;

use PHPUnit\Framework\TestCase;
use Yireo\TestUnitTests\Model\Greeter;

class GreeterTestCase extends TestCase
{
    public function testGreet(): void
    {
        $this->assertSame('Hello Yireo', (new Greeter())->greet('Yireo'));
    }
}
