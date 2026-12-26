<?php

namespace humhub\modules\agoralo\participation\models\forms;

use Yii;
use yii\base\Model;

/**
 * F-04 rejection: a reason of at least 10 characters, shown to the author.
 */
class RejectForm extends Model
{
    public $reason;

    public function rules()
    {
        return [
            [['reason'], 'trim'],
            [['reason'], 'required'],
            [['reason'], 'string', 'min' => 10, 'max' => 5000],
        ];
    }

    public function attributeLabels()
    {
        return [
            'reason' => Yii::t('AgoraloParticipationModule.base', 'Reason for rejection'),
        ];
    }
}
