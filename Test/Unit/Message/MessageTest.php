<?php declare(strict_types=1);

namespace Yireo\ExtensionCheckerTests\Test\Unit\Message;

use PHPUnit\Framework\TestCase;
use Yireo\ExtensionChecker\Message\Message;
use Yireo\ExtensionChecker\Message\MessageGroupLabels;

class MessageTest extends TestCase
{
    public function testToArray()
    {
        $message = new Message(new MessageGroupLabels(), 'Text', MessageGroupLabels::GROUP_WILDCARD_VERSION, 'Hint', 'Yireo_Test3');

        $this->assertSame([
            'message' => 'Text',
            'group' => MessageGroupLabels::GROUP_WILDCARD_VERSION,
            'suggestion' => 'Hint',
            'module' => 'Yireo_Test3',
        ], $message->toArray());
    }

    public function testGroupLabel()
    {
        $labels = new MessageGroupLabels();

        $this->assertSame('Wild card version', (new Message($labels, 'x', MessageGroupLabels::GROUP_WILDCARD_VERSION))->getGroupLabel());
        $this->assertSame('GROUP_CUSTOM', (new Message($labels, 'x', 'GROUP_CUSTOM'))->getGroupLabel());
    }

    public function testOnlyDebugMessagesAreDebug()
    {
        $labels = new MessageGroupLabels();

        $this->assertTrue((new Message($labels, 'x', MessageGroupLabels::GROUP_DEBUG))->isDebug());
        $this->assertFalse((new Message($labels, 'x', MessageGroupLabels::GROUP_EXCEPTION))->isDebug());
    }
}
