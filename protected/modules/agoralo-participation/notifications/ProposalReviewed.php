<?php

namespace humhub\modules\agoralo\participation\notifications;

use humhub\helpers\Html;
use humhub\modules\agoralo\participation\models\Action;
use humhub\modules\notification\components\BaseNotification;
use Yii;

/**
 * OQ-02: tells the author that their proposal was approved (consultation started) or rejected.
 * Source: the Action.
 */
class ProposalReviewed extends BaseNotification
{
    public $moduleId = 'agoralo-participation';

    public $requireOriginator = true;

    public $requireSource = true;

    public function getMailSubject()
    {
        return strip_tags($this->html());
    }

    public function html()
    {
        /** @var Action $action */
        $action = $this->source;
        $params = [
            '{displayName}' => Html::tag('strong', Html::encode($this->originator->displayName)),
            '{title}' => Html::tag('strong', Html::encode($action->title)),
        ];

        if ($action->stage === Action::STAGE_REJECTED) {
            return Yii::t('AgoraloParticipationModule.base', '{displayName} rejected your action proposal {title}.', $params);
        }

        return Yii::t('AgoraloParticipationModule.base', '{displayName} approved your action proposal {title}. The consultation has started.', $params);
    }
}
