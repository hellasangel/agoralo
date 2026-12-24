<?php

namespace humhub\modules\agoralo\volunteers\tests\codeception\functional;

use volunteers\FunctionalTester;

class AdminSettingsCest
{
    public function testAdminCanOpenTheSettingsPage(FunctionalTester $I)
    {
        $I->amAdmin();
        $I->amOnRoute('/agoralo-volunteers/admin/index');
        $I->seeResponseCodeIs(200);
        $I->see('Agoralo Volunteers – settings');
    }

    public function testRegularUserIsRefused(FunctionalTester $I)
    {
        $I->amUser1();
        $I->amOnRoute('/agoralo-volunteers/admin/index');
        $I->seeResponseCodeIs(403);
    }
}
