<?php

namespace humhub\modules\agoralo\volunteers\models;

use humhub\modules\agoralo\volunteers\helpers\LabelList;
use humhub\modules\agoralo\volunteers\Module;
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
    public $organiserGroupId;
    public $spaceGuid;
    public $skills;
    public $consentText;
    public $areaSuggestions;

    /** @var array<string, string> setting name => type */
    public const TYPES = [
        'organiserGroupId' => 'group',
        'spaceGuid' => 'space',
        'skills' => 'list',
        'consentText' => 'text',
        'areaSuggestions' => 'text',
    ];

    /** @var array<string, mixed> setting name => default value */
    public const DEFAULTS = [
        'organiserGroupId' => null,
        'spaceGuid' => '',
        'skills' => "other | Άλλο | Other",
        'consentText' => '',
        'areaSuggestions' => '',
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
        $module = Yii::$app->getModule('agoralo-volunteers');
        foreach (array_keys(self::TYPES) as $name) {
            $this->$name = self::value($module, $name);
        }
    }

    public function rules()
    {
        return [
            [['organiserGroupId'], 'exist', 'targetClass' => Group::class, 'targetAttribute' => 'id', 'skipOnEmpty' => true],
            [['spaceGuid'], 'validateSpaces'],
            [['skills'], 'required'],
            [['skills'], 'validateLabelList'],
            [['consentText'], 'string', 'max' => 10000],
            [['areaSuggestions'], 'string', 'max' => 10000],
            [['organiserGroupId'], 'validateCombination', 'skipOnEmpty' => false],
        ];
    }

    public function attributeLabels()
    {
        return [
            'organiserGroupId' => Yii::t('AgoraloVolunteersModule.base', 'Group of volunteer action organisers'),
            'spaceGuid' => Yii::t('AgoraloVolunteersModule.base', 'Space for volunteer actions'),
            'skills' => Yii::t('AgoraloVolunteersModule.base', 'Skills (one per line: key | Greek | English)'),
            'consentText' => Yii::t('AgoraloVolunteersModule.base', 'Consent text of the volunteer form'),
            'areaSuggestions' => Yii::t('AgoraloVolunteersModule.base', 'Area suggestions (one per line)'),
        ];
    }

    public function validateSpaces($attribute)
    {
        $guids = (array) $this->$attribute;
        foreach ($guids as $guid) {
            if ($guid !== '' && !Space::find()->where(['guid' => $guid])->exists()) {
                $this->addError($attribute, Yii::t('AgoraloVolunteersModule.base', 'Unknown space.'));
                return;
            }
        }
    }

    public function validateLabelList($attribute)
    {
        if (!LabelList::isValid((string) $this->$attribute)) {
            $this->addError($attribute, Yii::t('AgoraloVolunteersModule.base', 'Use one line per entry: key | Greek | English. Keys: lower-case letters, digits, underscore; no duplicates.'));
        }
    }

    public function validateCombination()
    {
    }

    public function save(): bool
    {
        if (!$this->validate()) {
            return false;
        }
        $module = Yii::$app->getModule('agoralo-volunteers');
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
