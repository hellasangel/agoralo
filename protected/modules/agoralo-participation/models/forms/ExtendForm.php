<?php

namespace humhub\modules\agoralo\participation\models\forms;

use DateTimeImmutable;
use DateTimeZone;
use humhub\modules\agoralo\participation\models\Action;
use humhub\modules\agoralo\participation\services\ConsultationService;
use Yii;
use yii\base\Model;

/**
 * F-05 extension: a new end date (DD/MM/YYYY). The consultation then ends on that day at the
 * same local time as the current end.
 */
class ExtendForm extends Model
{
    public $endDate;

    private Action $action;

    private ?DateTimeImmutable $newEnd = null;

    public function __construct(Action $action, $config = [])
    {
        $this->action = $action;
        parent::__construct($config);
    }

    public function rules()
    {
        return [
            [['endDate'], 'trim'],
            [['endDate'], 'required'],
            [['endDate'], 'validateEnd'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'endDate' => Yii::t('AgoraloParticipationModule.base', 'New end date (DD/MM/YYYY)'),
        ];
    }

    public static function userTimeZone(): DateTimeZone
    {
        return new DateTimeZone(Yii::$app->formatter->timeZone ?: Yii::$app->timeZone);
    }

    public function validateEnd($attribute)
    {
        $tz = self::userTimeZone();
        $date = DateTimeImmutable::createFromFormat('!d/m/Y', (string) $this->endDate, $tz);
        $errors = DateTimeImmutable::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            $this->addError($attribute, Yii::t('AgoraloParticipationModule.base', 'Enter a date as DD/MM/YYYY.'));
            return;
        }
        $currentEnd = Action::fromDb($this->action->consultation_end)->setTimezone($tz);
        $newEnd = $date->setTime((int) $currentEnd->format('H'), (int) $currentEnd->format('i'), (int) $currentEnd->format('s'));

        $error = (new ConsultationService())->validateNewEnd($this->action, $newEnd);
        if ($error !== null) {
            $this->addError($attribute, $error);
            return;
        }
        $this->newEnd = $newEnd;
    }

    public function save(): bool
    {
        if (!$this->validate()) {
            return false;
        }

        return (new ConsultationService())->extend($this->action, $this->newEnd);
    }
}
