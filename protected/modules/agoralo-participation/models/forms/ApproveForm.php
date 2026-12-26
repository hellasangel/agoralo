<?php

namespace humhub\modules\agoralo\participation\models\forms;

use humhub\modules\user\models\User;
use Yii;
use yii\base\Model;

/**
 * F-04 approval: coordinator (any registered user, default = the reviewing admin) and the
 * consultation duration (BR-13: default/min/max from the module settings).
 */
class ApproveForm extends Model
{
    /** @var string|array|null guid of the coordinator (user picker sends an array) */
    public $coordinator;

    /** @var int|string|null duration in days; empty = default */
    public $days;

    public function rules()
    {
        $module = Yii::$app->getModule('agoralo-participation');

        return [
            [['days'], 'trim'],
            [['days'], 'default', 'value' => (int) $module->getSettingValue('consultationDefaultDays')],
            [['days'], 'integer',
                'min' => (int) $module->getSettingValue('consultationMinDays'),
                'max' => (int) $module->getSettingValue('consultationMaxDays')],
            [['coordinator'], 'validateCoordinator', 'skipOnEmpty' => false],
        ];
    }

    public function attributeLabels()
    {
        return [
            'coordinator' => Yii::t('AgoraloParticipationModule.base', 'Coordinator'),
            'days' => Yii::t('AgoraloParticipationModule.base', 'Consultation duration (days)'),
        ];
    }

    public function validateCoordinator($attribute)
    {
        if ($this->getCoordinatorUser() === null) {
            $this->addError($attribute, Yii::t('AgoraloParticipationModule.base', 'Choose an active registered user.'));
        }
    }

    public function getCoordinatorUser(): ?User
    {
        $guid = is_array($this->coordinator) ? reset($this->coordinator) : $this->coordinator;
        if (empty($guid)) {
            return Yii::$app->user->getIdentity();
        }

        return User::findOne(['guid' => $guid, 'status' => User::STATUS_ENABLED]);
    }
}
