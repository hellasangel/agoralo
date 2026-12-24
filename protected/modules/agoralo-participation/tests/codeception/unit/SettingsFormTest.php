<?php

namespace humhub\modules\agoralo\participation\tests\codeception\unit;

use humhub\modules\agoralo\participation\helpers\LabelList;
use humhub\modules\agoralo\participation\models\SettingsForm;
use humhub\modules\space\models\Space;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class SettingsFormTest extends HumHubDbTestCase
{
    private function module()
    {
        return Yii::$app->getModule('agoralo-participation');
    }

    public function testDefaultsAreReturnedWhenNothingIsSaved()
    {
        $this->assertSame(21, SettingsForm::value($this->module(), 'consultationDefaultDays'));
        $this->assertSame(7, SettingsForm::value($this->module(), 'consultationMinDays'));
        $this->assertSame(60, SettingsForm::value($this->module(), 'consultationMaxDays'));
        $this->assertSame(100, SettingsForm::value($this->module(), 'duplicateRadius'));
        $this->assertSame([], SettingsForm::value($this->module(), 'actionSpaceGuids'));
    }

    public function testValidSettingsAreSavedAndReadBackTyped()
    {
        $guid = Space::findOne(1)->guid;
        $form = new SettingsForm();
        $form->actionSpaceGuids = [$guid];
        $form->consultationDefaultDays = '30';
        $form->categories = "water | Ύδρευση | Water supply\nother | Άλλο | Other";
        $this->assertTrue($form->save(), json_encode($form->getErrors()));

        $this->assertSame(30, $this->module()->getSettingValue('consultationDefaultDays'));
        $this->assertSame([$guid], $this->module()->getSettingValue('actionSpaceGuids'));
        $this->assertSame(['water' => 'Ύδρευση', 'other' => 'Άλλο'], LabelList::options($this->module()->getSettingValue('categories'), 'el'));
    }

    public function testDefaultOutsideMinAndMaxIsRejected()
    {
        $form = new SettingsForm();
        $form->consultationDefaultDays = 61;
        $this->assertFalse($form->save());
        $this->assertArrayHasKey('consultationDefaultDays', $form->getErrors());
    }

    public function testUnknownSpaceIsRejected()
    {
        $form = new SettingsForm();
        $form->reportSpaceGuids = ['not-a-space'];
        $this->assertFalse($form->save());
        $this->assertArrayHasKey('reportSpaceGuids', $form->getErrors());
    }

    public function testInvalidCategoryListIsRejected()
    {
        $form = new SettingsForm();
        $form->categories = "Water | Ύδρευση";
        $this->assertFalse($form->save());
        $this->assertArrayHasKey('categories', $form->getErrors());
    }

    public function testInvalidMapBoundsAreRejected()
    {
        $form = new SettingsForm();
        $form->mapBounds = '35.8,27.6,36.5';
        $this->assertFalse($form->save());
        $form->mapBounds = '35.85,27.68,36.47,28.25';
        $this->assertTrue($form->save(), json_encode($form->getErrors()));
    }
}
