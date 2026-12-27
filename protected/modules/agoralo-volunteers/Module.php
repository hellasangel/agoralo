<?php

namespace humhub\modules\agoralo\volunteers;

use humhub\modules\content\components\ContentContainerModule;
use humhub\modules\space\models\Space;
use humhub\modules\agoralo\volunteers\models\SettingsForm;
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
        return Url::to(['/agoralo-volunteers/admin/index']);
    }

    /**
     * @inheritdoc
     */
    public function getName()
    {
        return Yii::t('AgoraloVolunteersModule.base', 'Agoralo Volunteers');
    }

    /**
     * @inheritdoc
     */
    public function getDescription()
    {
        return Yii::t('AgoraloVolunteersModule.base', 'Volunteer profiles and search, volunteer actions with slots and waiting lists.');
    }

    /**
     * Typed value of a module setting, with its default when not set.
     */
    public function getSettingValue(string $name): mixed
    {
        return SettingsForm::value($this, $name);
    }
}
