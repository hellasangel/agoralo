<?php

namespace humhub\modules\agoralo\volunteers\tests\codeception\unit;

use humhub\modules\agoralo\volunteers\models\SettingsForm;
use humhub\modules\space\models\Space;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class SettingsFormTest extends HumHubDbTestCase
{
    private function module()
    {
        return Yii::$app->getModule('agoralo-volunteers');
    }

    public function testDefaultsAreReturnedWhenNothingIsSaved()
    {
        $this->assertSame('', SettingsForm::value($this->module(), 'spaceGuid'));
        $this->assertSame('other | Άλλο | Other', SettingsForm::value($this->module(), 'skills'));
        $this->assertNull(SettingsForm::value($this->module(), 'organiserGroupId'));
    }

    public function testSpaceFromPickerIsStoredAsSingleGuid()
    {
        $guid = Space::findOne(1)->guid;
        $form = new SettingsForm();
        $form->spaceGuid = [$guid];
        $form->skills = "first_aid | Πρώτες βοήθειες | First aid";
        $this->assertTrue($form->save(), json_encode($form->getErrors()));
        $this->assertSame($guid, $this->module()->getSettingValue('spaceGuid'));
    }

    public function testEmptySkillListIsRejected()
    {
        $form = new SettingsForm();
        $form->skills = '';
        $this->assertFalse($form->save());
        $this->assertArrayHasKey('skills', $form->getErrors());
    }
}
