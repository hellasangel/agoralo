<?php

namespace humhub\modules\agoralo\voting\tests\codeception\functional;

use voting\FunctionalTester;

class AdminSettingsCest
{
    public function testAdminCanOpenTheSettingsPage(FunctionalTester $I)
    {
        $I->amAdmin();
        $I->amOnRoute('/agoralo-voting/admin/index');
        $I->seeResponseCodeIs(200);
        $I->see('Agoralo Voting – settings');
    }

    public function testRegularUserIsRefused(FunctionalTester $I)
    {
        $I->amUser1();
        $I->amOnRoute('/agoralo-voting/admin/index');
        $I->seeResponseCodeIs(403);
    }
}
