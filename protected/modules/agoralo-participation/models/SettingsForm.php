<?php

namespace humhub\modules\agoralo\participation\models;

use humhub\modules\agoralo\participation\helpers\LabelList;
use humhub\modules\agoralo\participation\Module;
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
    public $actionSpaceGuids;
    public $reportSpaceGuids;
    public $consultationDefaultDays;
    public $consultationMinDays;
    public $consultationMaxDays;
    public $consultationRules;
    public $categories;
    public $duplicateRadius;
    public $maxPhotos;
    public $mapTileUrl;
    public $mapAttribution;
    public $mapCenterLat;
    public $mapCenterLng;
    public $mapZoom;
    public $mapBounds;
    public $geocoderUrl;

    /** @var array<string, string> setting name => type */
    public const TYPES = [
        'actionSpaceGuids' => 'spaces',
        'reportSpaceGuids' => 'spaces',
        'consultationDefaultDays' => 'int',
        'consultationMinDays' => 'int',
        'consultationMaxDays' => 'int',
        'consultationRules' => 'text',
        'categories' => 'list',
        'duplicateRadius' => 'int',
        'maxPhotos' => 'int',
        'mapTileUrl' => 'string',
        'mapAttribution' => 'string',
        'mapCenterLat' => 'float',
        'mapCenterLng' => 'float',
        'mapZoom' => 'int',
        'mapBounds' => 'bounds',
        'geocoderUrl' => 'string',
    ];

    /** @var array<string, mixed> setting name => default value */
    public const DEFAULTS = [
        'actionSpaceGuids' => [],
        'reportSpaceGuids' => [],
        'consultationDefaultDays' => 21,
        'consultationMinDays' => 7,
        'consultationMaxDays' => 60,
        'consultationRules' => '',
        'categories' => "other | Άλλο | Other",
        'duplicateRadius' => 100,
        'maxPhotos' => 5,
        'mapTileUrl' => "https://tile.openstreetmap.org/{z}/{x}/{y}.png",
        'mapAttribution' => "&copy; OpenStreetMap contributors",
        'mapCenterLat' => 38.5,
        'mapCenterLng' => 23.5,
        'mapZoom' => 6,
        'mapBounds' => '',
        'geocoderUrl' => "https://nominatim.openstreetmap.org/search",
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
        $module = Yii::$app->getModule('agoralo-participation');
        foreach (array_keys(self::TYPES) as $name) {
            $this->$name = self::value($module, $name);
        }
    }

    public function rules()
    {
        return [
            [['actionSpaceGuids'], 'validateSpaces'],
            [['reportSpaceGuids'], 'validateSpaces'],
            [['consultationDefaultDays'], 'integer', 'min' => 1, 'max' => 365],
            [['consultationMinDays'], 'integer', 'min' => 1, 'max' => 365],
            [['consultationMaxDays'], 'integer', 'min' => 1, 'max' => 365],
            [['consultationRules'], 'string', 'max' => 10000],
            [['categories'], 'required'],
            [['categories'], 'validateLabelList'],
            [['duplicateRadius'], 'integer', 'min' => 1, 'max' => 5000],
            [['maxPhotos'], 'integer', 'min' => 0, 'max' => 20],
            [['mapTileUrl'], 'string', 'max' => 500],
            [['mapAttribution'], 'string', 'max' => 500],
            [['mapCenterLat'], 'number', 'min' => -90, 'max' => 90],
            [['mapCenterLng'], 'number', 'min' => -180, 'max' => 180],
            [['mapZoom'], 'integer', 'min' => 1, 'max' => 19],
            [['mapBounds'], 'match', 'pattern' => '/^\\s*$|^\\s*-?\\d+(\\.\\d+)?\\s*,\\s*-?\\d+(\\.\\d+)?\\s*,\\s*-?\\d+(\\.\\d+)?\\s*,\\s*-?\\d+(\\.\\d+)?\\s*$/'],
            [['geocoderUrl'], 'string', 'max' => 500],
            [['actionSpaceGuids'], 'validateCombination', 'skipOnEmpty' => false],
        ];
    }

    public function attributeLabels()
    {
        return [
            'actionSpaceGuids' => Yii::t('AgoraloParticipationModule.base', 'Spaces for action proposals'),
            'reportSpaceGuids' => Yii::t('AgoraloParticipationModule.base', 'Spaces for problem reports'),
            'consultationDefaultDays' => Yii::t('AgoraloParticipationModule.base', 'Default consultation duration (days)'),
            'consultationMinDays' => Yii::t('AgoraloParticipationModule.base', 'Minimum consultation duration (days)'),
            'consultationMaxDays' => Yii::t('AgoraloParticipationModule.base', 'Maximum consultation duration (days)'),
            'consultationRules' => Yii::t('AgoraloParticipationModule.base', 'Participation rules shown on every consultation'),
            'categories' => Yii::t('AgoraloParticipationModule.base', 'Report categories (one per line: key | Greek | English)'),
            'duplicateRadius' => Yii::t('AgoraloParticipationModule.base', 'Radius for duplicate reports (metres)'),
            'maxPhotos' => Yii::t('AgoraloParticipationModule.base', 'Maximum photos per report'),
            'mapTileUrl' => Yii::t('AgoraloParticipationModule.base', 'Map tile URL'),
            'mapAttribution' => Yii::t('AgoraloParticipationModule.base', 'Map attribution'),
            'mapCenterLat' => Yii::t('AgoraloParticipationModule.base', 'Map centre latitude'),
            'mapCenterLng' => Yii::t('AgoraloParticipationModule.base', 'Map centre longitude'),
            'mapZoom' => Yii::t('AgoraloParticipationModule.base', 'Initial map zoom'),
            'mapBounds' => Yii::t('AgoraloParticipationModule.base', 'Area bounds for place search (south,west,north,east)'),
            'geocoderUrl' => Yii::t('AgoraloParticipationModule.base', 'Place search (geocoder) URL'),
        ];
    }

    public function validateSpaces($attribute)
    {
        $guids = (array) $this->$attribute;
        foreach ($guids as $guid) {
            if ($guid !== '' && !Space::find()->where(['guid' => $guid])->exists()) {
                $this->addError($attribute, Yii::t('AgoraloParticipationModule.base', 'Unknown space.'));
                return;
            }
        }
    }

    public function validateLabelList($attribute)
    {
        if (!LabelList::isValid((string) $this->$attribute)) {
            $this->addError($attribute, Yii::t('AgoraloParticipationModule.base', 'Use one line per entry: key | Greek | English. Keys: lower-case letters, digits, underscore; no duplicates.'));
        }
    }

    public function validateCombination()
    {
        if (!$this->hasErrors() && !((int) $this->consultationMinDays <= (int) $this->consultationDefaultDays && (int) $this->consultationDefaultDays <= (int) $this->consultationMaxDays)) {
            $this->addError('consultationDefaultDays', Yii::t('AgoraloParticipationModule.base', 'The default must lie between the minimum and the maximum.'));
        }
    }

    public function save(): bool
    {
        if (!$this->validate()) {
            return false;
        }
        $module = Yii::$app->getModule('agoralo-participation');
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
