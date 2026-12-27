<?php

namespace humhub\modules\agoralo\participation\tests\codeception\functional;

use participation\FunctionalTester;

class AdminSettingsCest
{
    public function testAdminCanOpenTheSettingsPage(FunctionalTester $I)
    {
        $I->amAdmin();
        $I->amOnRoute('/agoralo-participation/admin/index');
        $I->seeResponseCodeIs(200);
        $I->see('Agoralo Participation – settings');
    }

    public function testRegularUserIsRefused(FunctionalTester $I)
    {
        $I->amUser1();
        $I->amOnRoute('/agoralo-participation/admin/index');
        $I->seeResponseCodeIs(403);
    }
}
