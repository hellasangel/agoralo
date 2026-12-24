<?php

namespace humhub\modules\agoralo\voting;

use humhub\modules\content\components\ContentContainerModule;
use humhub\modules\space\models\Space;
use humhub\modules\agoralo\voting\models\SettingsForm;
use Yii;
use yii\helpers\Url;

class Module extends ContentContainerModule
{
    public $resourcesPath = 'resources';

    /**
     * @inheritdoc
     */
    public function getContentContainerTypes()
    {
        return [Space::class];
    }

    /**
     * @inheritdoc
     */
    public function getConfigUrl()
    {
        return Url::to(['/agoralo-voting/admin/index']);
    }

    /**
     * @inheritdoc
     */
    public function getName()
    {
        return Yii::t('AgoraloVotingModule.base', 'Agoralo Voting');
    }

    /**
     * @inheritdoc
     */
    public function getDescription()
    {
        return Yii::t('AgoraloVotingModule.base', 'Votes on actions and other questions, with eligibility, critical mass and results.');
    }

    /**
     * Typed value of a module setting, with its default when not set.
     */
    public function getSettingValue(string $name): mixed
    {
        return SettingsForm::value($this, $name);
    }
}
