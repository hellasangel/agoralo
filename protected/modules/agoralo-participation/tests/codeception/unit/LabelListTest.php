<?php

namespace humhub\modules\agoralo\participation\tests\codeception\unit;

use humhub\modules\agoralo\participation\helpers\LabelList;
use tests\codeception\_support\HumHubDbTestCase;

class LabelListTest extends HumHubDbTestCase
{
    public function testParsesKeysAndLabels()
    {
        $text = "first_aid | Πρώτες βοήθειες | First aid\r\n\nother | Άλλο | Other\n";
        $this->assertSame([
            'first_aid' => ['el' => 'Πρώτες βοήθειες', 'en' => 'First aid'],
            'other' => ['el' => 'Άλλο', 'en' => 'Other'],
        ], LabelList::parse($text));
        $this->assertSame(['first_aid' => 'First aid', 'other' => 'Other'], LabelList::options($text, 'en-US'));
        $this->assertSame(['first_aid' => 'Πρώτες βοήθειες', 'other' => 'Άλλο'], LabelList::options($text, 'el'));
    }

    public function testRejectsMalformedLists()
    {
        $this->assertFalse(LabelList::isValid(''));
        $this->assertFalse(LabelList::isValid('Upper | Α | A'));
        $this->assertFalse(LabelList::isValid('a | Α'));
        $this->assertFalse(LabelList::isValid("a | Α | A\na | Β | B"));
        $this->assertTrue(LabelList::isValid('a | Α | A'));
    }
}
