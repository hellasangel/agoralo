<?php

namespace humhub\modules\agoralo\participation;

use humhub\modules\content\components\ContentContainerModule;
use humhub\modules\space\models\Space;
use humhub\modules\agoralo\participation\models\Action;
use humhub\modules\agoralo\participation\models\SettingsForm;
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
        return Url::to(['/agoralo-participation/admin/index']);
    }

    /**
     * @inheritdoc
     */
    public function getName()
    {
        return Yii::t('AgoraloParticipationModule.base', 'Agoralo Participation');
    }

    /**
     * @inheritdoc
     */
    public function getDescription()
    {
        return Yii::t('AgoraloParticipationModule.base', 'Problem reports on a map, action proposals with review, consultation and the action lifecycle.');
    }

    /**
     * @inheritdoc
     */
    public function getContentClasses(): array
    {
        return [Action::class];
    }

    /**
     * @inheritdoc
     */
    public function disable()
    {
        foreach (Action::find()->each() as $action) {
            $action->hardDelete();
        }

        return parent::disable();
    }

    /**
     * Typed value of a module setting, with its default when not set.
     */
    public function getSettingValue(string $name): mixed
    {
        return SettingsForm::value($this, $name);
    }
}
