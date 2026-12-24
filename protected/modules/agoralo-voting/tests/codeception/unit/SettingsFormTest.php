<?php

namespace humhub\modules\agoralo\voting\tests\codeception\unit;

use humhub\modules\agoralo\voting\models\SettingsForm;
use humhub\modules\user\models\Group;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class SettingsFormTest extends HumHubDbTestCase
{
    private function module()
    {
        return Yii::$app->getModule('agoralo-voting');
    }

    public function testDefaultsAreReturnedWhenNothingIsSaved()
    {
        $this->assertSame(14, SettingsForm::value($this->module(), 'durationDefaultDays'));
        $this->assertSame(3, SettingsForm::value($this->module(), 'durationMinDays'));
        $this->assertSame(30, SettingsForm::value($this->module(), 'durationMaxDays'));
        $this->assertSame(1, SettingsForm::value($this->module(), 'minCriticalMass'));
        $this->assertNull(SettingsForm::value($this->module(), 'eligibleGroupId'));
    }

    public function testEligibleGroupAndCriticalMassAreSaved()
    {
        $group = Group::find()->one();
        $form = new SettingsForm();
        $form->eligibleGroupId = $group->id;
        $form->minCriticalMass = '20';
        $this->assertTrue($form->save(), json_encode($form->getErrors()));
        $this->assertSame((int) $group->id, $this->module()->getSettingValue('eligibleGroupId'));
        $this->assertSame(20, $this->module()->getSettingValue('minCriticalMass'));
    }

    public function testUnknownGroupIsRejected()
    {
        $form = new SettingsForm();
        $form->eligibleGroupId = 999999;
        $this->assertFalse($form->save());
        $this->assertArrayHasKey('eligibleGroupId', $form->getErrors());
    }

    public function testCriticalMassBelowOneIsRejected()
    {
        $form = new SettingsForm();
        $form->minCriticalMass = 0;
        $this->assertFalse($form->save());
        $this->assertArrayHasKey('minCriticalMass', $form->getErrors());
    }

    public function testDefaultDurationOutsideMinAndMaxIsRejected()
    {
        $form = new SettingsForm();
        $form->durationDefaultDays = 2;
        $this->assertFalse($form->save());
        $this->assertArrayHasKey('durationDefaultDays', $form->getErrors());
    }
}
