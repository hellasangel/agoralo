<?php

namespace humhub\modules\agoralo\voting\models;

use humhub\modules\agoralo\voting\Module;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\Group;
use Yii;
use yii\base\Model;

/**
 * Admin settings of the module. Organisation-specific values (lists, spaces, groups)
 * are set here or by the setup profile, never hard-coded.
 */
class SettingsForm extends Model
{
    public $eligibleGroupId;
    public $minCriticalMass;
    public $durationDefaultDays;
    public $durationMinDays;
    public $durationMaxDays;
    public $approvalMeaningText;

    /** @var array<string, string> setting name => type */
    public const TYPES = [
        'eligibleGroupId' => 'group',
        'minCriticalMass' => 'int',
        'durationDefaultDays' => 'int',
        'durationMinDays' => 'int',
        'durationMaxDays' => 'int',
        'approvalMeaningText' => 'text',
    ];

    /** @var array<string, mixed> setting name => default value */
    public const DEFAULTS = [
        'eligibleGroupId' => null,
        'minCriticalMass' => 1,
        'durationDefaultDays' => 14,
        'durationMinDays' => 3,
        'durationMaxDays' => 30,
        'approvalMeaningText' => '',
    ];

    public static function value(Module $module, string $name): mixed
    {
        if (!array_key_exists($name, self::TYPES)) {
            throw new \InvalidArgumentException('Unknown setting: ' . $name);
        }
        $raw = $module->settings->get($name);
        if ($raw === null || $raw === '') {
            return self::DEFAULTS[$name];
        }

        return match (self::TYPES[$name]) {
            'int' => (int) $raw,
            'float' => (float) $raw,
            'group' => (int) $raw,
            'spaces' => json_decode($raw, true) ?: [],
            default => $raw,
        };
    }

    public function init()
    {
        parent::init();
        $module = Yii::$app->getModule('agoralo-voting');
        foreach (array_keys(self::TYPES) as $name) {
            $this->$name = self::value($module, $name);
        }
    }

    public function rules()
    {
        return [
            [['eligibleGroupId'], 'exist', 'targetClass' => Group::class, 'targetAttribute' => 'id', 'skipOnEmpty' => true],
            [['minCriticalMass'], 'integer', 'min' => 1, 'max' => 1000000],
            [['durationDefaultDays'], 'integer', 'min' => 1, 'max' => 365],
            [['durationMinDays'], 'integer', 'min' => 1, 'max' => 365],
            [['durationMaxDays'], 'integer', 'min' => 1, 'max' => 365],
            [['approvalMeaningText'], 'string', 'max' => 10000],
            [['eligibleGroupId'], 'validateCombination', 'skipOnEmpty' => false],
        ];
    }

    public function attributeLabels()
    {
        return [
            'eligibleGroupId' => Yii::t('AgoraloVotingModule.base', 'Group of members who may vote'),
            'minCriticalMass' => Yii::t('AgoraloVotingModule.base', 'Platform minimum critical mass'),
            'durationDefaultDays' => Yii::t('AgoraloVotingModule.base', 'Default vote duration (days)'),
            'durationMinDays' => Yii::t('AgoraloVotingModule.base', 'Minimum vote duration (days)'),
            'durationMaxDays' => Yii::t('AgoraloVotingModule.base', 'Maximum vote duration (days)'),
            'approvalMeaningText' => Yii::t('AgoraloVotingModule.base', 'What approval of an action means (shown before voting)'),
        ];
    }

    public function validateSpaces($attribute)
    {
        $guids = (array) $this->$attribute;
        foreach ($guids as $guid) {
            if ($guid !== '' && !Space::find()->where(['guid' => $guid])->exists()) {
                $this->addError($attribute, Yii::t('AgoraloVotingModule.base', 'Unknown space.'));
                return;
            }
        }
    }

    public function validateCombination()
    {
        if (!$this->hasErrors() && !((int) $this->durationMinDays <= (int) $this->durationDefaultDays && (int) $this->durationDefaultDays <= (int) $this->durationMaxDays)) {
            $this->addError('durationDefaultDays', Yii::t('AgoraloVotingModule.base', 'The default must lie between the minimum and the maximum.'));
        }
    }

    public function save(): bool
    {
        if (!$this->validate()) {
            return false;
        }
        $module = Yii::$app->getModule('agoralo-voting');
        foreach (self::TYPES as $name => $type) {
            $value = $this->$name;
            if ($type === 'spaces') {
                $value = json_encode(array_values(array_filter((array) $value)));
            } elseif ($type === 'space' && is_array($value)) {
                $value = (string) (reset($value) ?: '');
            }
            $module->settings->set($name, $value === null ? '' : (string) $value);
        }

        return true;
    }
}
