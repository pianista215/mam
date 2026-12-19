<?php

namespace app\models\forms;

use app\config\Config;
use app\config\ConfigHelper as CK;
use app\models\Airport;
use yii\base\Model;
use Yii;

class SiteSettingsForm extends Model
{
    public $registration_start;
    public $registration_end;
    public $registration_start_location;

    public $chunks_storage_path;
    public $images_storage_path;
    public $acars_releases_path;
    public $acars_installer_name;

    public $token_life_h;
    public $charter_ratio;

    public $airline_name;
    public $no_reply_mail;
    public $support_mail;
    public $operations_mail;
    public $site_url;

    public $x_url;
    public $instagram_url;
    public $facebook_url;

    public $statistics_email_list;
    public $statistics_email_language;

    public $discord_webhook_url;

    public $aircraft_type_resources_storage_path;
    public $aircraft_type_resources_limit_mb;

    public $pax_adult_weight_kg;
    public $pax_child_weight_kg;
    public $pax_checked_baggage_kg;

    public $pax_occ_cargo_min;
    public $pax_occ_cargo_max;
    public $pax_occ_high_min;
    public $pax_occ_high_max;
    public $pax_occ_low_min;
    public $pax_occ_low_max;

    public $pax_bags_ratio_min;
    public $pax_bags_ratio_max;

    public function rules()
    {
        return [
            [['registration_start','registration_end','registration_start_location',
              'chunks_storage_path','images_storage_path','acars_releases_path','acars_installer_name',
              'token_life_h','charter_ratio','airline_name','no_reply_mail','support_mail','operations_mail','site_url',
              'x_url','instagram_url','facebook_url','statistics_email_list','statistics_email_language',
              'discord_webhook_url',
              'aircraft_type_resources_storage_path','aircraft_type_resources_limit_mb',
              'pax_adult_weight_kg','pax_child_weight_kg','pax_checked_baggage_kg',
              'pax_occ_cargo_min','pax_occ_cargo_max',
              'pax_occ_high_min','pax_occ_high_max',
              'pax_occ_low_min','pax_occ_low_max',
              'pax_bags_ratio_min','pax_bags_ratio_max'], 'trim'],

            [['registration_start','registration_end'], 'date', 'format' => 'php:Y-m-d'],
            ['registration_start_location', 'filter', 'filter' => 'strtoupper'],
            ['registration_start_location', 'string', 'max' => 4],

            [
                'registration_start_location',
                'exist',
                'skipOnError' => true,
                'targetClass' => Airport::class,
                'targetAttribute' => ['registration_start_location' => 'icao_code'],
            ],

            [['chunks_storage_path','images_storage_path','acars_releases_path','aircraft_type_resources_storage_path'], 'validatePath'],

            ['aircraft_type_resources_limit_mb', 'integer', 'min' => 1],

            [['pax_adult_weight_kg', 'pax_child_weight_kg', 'pax_checked_baggage_kg'], 'integer', 'min' => 1],

            [['pax_occ_cargo_min','pax_occ_cargo_max',
              'pax_occ_high_min','pax_occ_high_max',
              'pax_occ_low_min','pax_occ_low_max',
              'pax_bags_ratio_min','pax_bags_ratio_max'], 'integer', 'min' => 0, 'max' => 100],

            ['pax_occ_cargo_min', 'compare', 'compareAttribute' => 'pax_occ_cargo_max', 'operator' => '<=', 'type' => 'number'],
            ['pax_occ_high_min',  'compare', 'compareAttribute' => 'pax_occ_high_max',  'operator' => '<=', 'type' => 'number'],
            ['pax_occ_low_min',   'compare', 'compareAttribute' => 'pax_occ_low_max',   'operator' => '<=', 'type' => 'number'],
            ['pax_bags_ratio_min', 'compare', 'compareAttribute' => 'pax_bags_ratio_max', 'operator' => '<=', 'type' => 'number'],

            ['token_life_h', 'integer', 'min' => 1],

            ['charter_ratio', 'filter', 'filter' => [$this, 'normalizeDecimal']],
            ['charter_ratio', 'number'],
            ['charter_ratio', 'number', 'min' => 0, 'max' => 1],

            [['no_reply_mail','support_mail','operations_mail'], 'email'],

            [['x_url','instagram_url','facebook_url','site_url'], 'url'],

            ['statistics_email_list', 'email'],

            ['statistics_email_language', 'in', 'range' => ['en', 'es']],

            ['discord_webhook_url', 'url'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'registration_start' => Yii::t('app', 'Registration start date'),
            'registration_end' => Yii::t('app', 'Registration end date'),
            'registration_start_location' => Yii::t('app', 'Registration start airport'),

            'chunks_storage_path' => Yii::t('app', 'Chunks storage path'),
            'images_storage_path' => Yii::t('app', 'Images storage path'),
            'acars_releases_path' => Yii::t('app', 'ACARS releases path'),
            'acars_installer_name' => Yii::t('app', 'ACARS installer filename'),

            'token_life_h' => Yii::t('app', 'Token lifetime (hours)'),
            'charter_ratio' => Yii::t('app', 'Charter ratio'),

            'airline_name' => Yii::t('app', 'Airline name'),
            'no_reply_mail' => Yii::t('app', 'No-reply email'),
            'support_mail' => Yii::t('app', 'Support email'),
            'operations_mail' => Yii::t('app', 'Operations email'),
            'site_url' => Yii::t('app', 'Site URL'),

            'x_url' => Yii::t('app', 'X / Twitter URL'),
            'instagram_url' => Yii::t('app', 'Instagram URL'),
            'facebook_url' => Yii::t('app', 'Facebook URL'),

            'statistics_email_list' => Yii::t('app', 'Statistics email'),
            'statistics_email_language' => Yii::t('app', 'Statistics email language'),
            'discord_webhook_url' => Yii::t('app', 'Discord webhook URL'),

            'aircraft_type_resources_storage_path' => Yii::t('app', 'Aircraft type resources storage path'),
            'aircraft_type_resources_limit_mb'     => Yii::t('app', 'Aircraft type resources limit (MB)'),

            'pax_adult_weight_kg'    => Yii::t('app', 'Adult passenger weight (Kg)'),
            'pax_child_weight_kg'    => Yii::t('app', 'Child passenger weight (Kg)'),
            'pax_checked_baggage_kg' => Yii::t('app', 'Checked baggage weight (Kg)'),

            'pax_occ_cargo_min' => Yii::t('app', 'Cargo-only flights fill min (%)'),
            'pax_occ_cargo_max' => Yii::t('app', 'Cargo-only flights fill max (%)'),
            'pax_occ_high_min'  => Yii::t('app', 'Pax high-traffic occupancy min (%)'),
            'pax_occ_high_max'  => Yii::t('app', 'Pax high-traffic occupancy max (%)'),
            'pax_occ_low_min'   => Yii::t('app', 'Pax low-traffic occupancy min (%)'),
            'pax_occ_low_max'   => Yii::t('app', 'Pax low-traffic occupancy max (%)'),

            'pax_bags_ratio_min' => Yii::t('app', 'Checked baggage ratio min (%)'),
            'pax_bags_ratio_max' => Yii::t('app', 'Checked baggage ratio max (%)'),
        ];
    }

    public function attributes()
    {
        return [
            CK::REGISTRATION_START,
            CK::REGISTRATION_END,
            CK::REGISTRATION_START_LOCATION,
            CK::CHUNKS_STORAGE_PATH,
            CK::IMAGES_STORAGE_PATH,
            CK::ACARS_RELEASES_PATH,
            CK::ACARS_INSTALLER_NAME,
            CK::TOKEN_LIFE_H,
            CK::CHARTER_RATIO,
            CK::AIRLINE_NAME,
            CK::NO_REPLY_MAIL,
            CK::SUPPORT_MAIL,
            CK::OPERATIONS_MAIL,
            CK::SITE_URL,
            CK::X_URL,
            CK::INSTAGRAM_URL,
            CK::FACEBOOK_URL,
            CK::STATISTICS_EMAIL_LIST,
            CK::STATISTICS_EMAIL_LANGUAGE,
            CK::DISCORD_WEBHOOK_URL,
            CK::AIRCRAFT_TYPE_RESOURCES_STORAGE_PATH,
            CK::AIRCRAFT_TYPE_RESOURCES_LIMIT_MB,
            CK::PAX_ADULT_WEIGHT_KG,
            CK::PAX_CHILD_WEIGHT_KG,
            CK::PAX_CHECKED_BAGGAGE_KG,
            CK::PAX_OCC_CARGO_MIN,
            CK::PAX_OCC_CARGO_MAX,
            CK::PAX_OCC_HIGH_MIN,
            CK::PAX_OCC_HIGH_MAX,
            CK::PAX_OCC_LOW_MIN,
            CK::PAX_OCC_LOW_MAX,
            CK::PAX_BAGS_RATIO_MIN,
            CK::PAX_BAGS_RATIO_MAX,
        ];
    }


    public function loadFromConfig()
    {
        foreach ($this->attributes() as $attr) {
            $this->$attr = Config::get($attr);
        }
    }

    public function normalizeDecimal($value)
    {
        if ($value === null || $value === '') {
            return $value;
        }

        $value = str_replace(',', '.', $value);
        return $value;
    }


    public function save()
    {
        if (!$this->validate()) {
            return false;
        }

        foreach ($this->attributes() as $attr) {
            $new = (string)$this->$attr;
            $old = (string)Config::get($attr);

            if ($new !== $old) {
                Config::set($attr, $new);
            }
        }

        return true;
    }

    public function validatePath($attribute)
    {
        $value = $this->$attribute;

        if ($value === null || $value === '') {
            return; // no validar si vacío
        }

        if ($value[0] !== '/') {
            $this->addError($attribute, Yii::t('app', '{field} must be an absolute path.', [
                'field' => $this->getAttributeLabel($attribute),
            ]));
            return;
        }

        if (!is_dir($value)) {
            $this->addError($attribute, Yii::t('app', '{field} does not exist or is not a directory.', [
                'field' => $this->getAttributeLabel($attribute),
            ]));
        }
    }

}
