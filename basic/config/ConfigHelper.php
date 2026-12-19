<?php

namespace app\config;
use DateTime;

class ConfigHelper
{
    // Registration
    public const REGISTRATION_START = 'registration_start';
    public const REGISTRATION_END = 'registration_end';
    public const REGISTRATION_START_LOCATION = 'registration_start_location';

    // Settings
    public const CHUNKS_STORAGE_PATH = 'chunks_storage_path';
    public const IMAGES_STORAGE_PATH = 'images_storage_path';
    public const ACARS_RELEASES_PATH = 'acars_releases_path';
    public const ACARS_INSTALLER_NAME = 'acars_installer_name';
    public const TOKEN_LIFE_H = 'token_life_h';
    public const CHARTER_RATIO = 'charter_ratio';
    public const AIRCRAFT_TYPE_RESOURCES_STORAGE_PATH = 'aircraft_type_resources_storage_path';
    public const AIRCRAFT_TYPE_RESOURCES_LIMIT_MB     = 'aircraft_type_resources_limit_mb';

    // Global
    public const AIRLINE_NAME = 'airline_name';
    public const NO_REPLY_MAIL = 'no_reply_mail';
    public const SUPPORT_MAIL = 'support_mail';
    public const OPERATIONS_MAIL = 'operations_mail';
    public const SITE_URL = 'site_url';

    // Footer
    public const X_URL = 'x_url';
    public const INSTAGRAM_URL = 'instagram_url';
    public const FACEBOOK_URL = 'facebook_url';

    // Statistics
    public const STATISTICS_EMAIL_LIST = 'statistics_email_list';
    public const STATISTICS_EMAIL_LANGUAGE = 'statistics_email_language';
    public const DISCORD_WEBHOOK_URL = 'discord_webhook_url';

    // Payload weights
    public const PAX_ADULT_WEIGHT_KG    = 'pax_adult_weight_kg';
    public const PAX_CHILD_WEIGHT_KG    = 'pax_child_weight_kg';
    public const PAX_CHECKED_BAGGAGE_KG = 'pax_checked_baggage_kg';

    public const PAX_OCC_CARGO_MIN = 'pax_occ_cargo_min';
    public const PAX_OCC_CARGO_MAX = 'pax_occ_cargo_max';
    public const PAX_OCC_HIGH_MIN  = 'pax_occ_high_min';
    public const PAX_OCC_HIGH_MAX  = 'pax_occ_high_max';
    public const PAX_OCC_LOW_MIN   = 'pax_occ_low_min';
    public const PAX_OCC_LOW_MAX   = 'pax_occ_low_max';

    public const PAX_BAGS_RATIO_MIN = 'pax_bags_ratio_min';
    public const PAX_BAGS_RATIO_MAX = 'pax_bags_ratio_max';

    public static function getRegistrationStart(): ?DateTime
    {
        $value = Config::get(self::REGISTRATION_START);
        if ($value === null) {
            return null;
        }
        return DateTime::createFromFormat('Y-m-d', $value);
    }

    public static function getRegistrationEnd(): ?DateTime
    {
        $value = Config::get(self::REGISTRATION_END);
        if ($value === null) {
            return null;
        }
        return DateTime::createFromFormat('Y-m-d', $value);
    }

    public static function getRegistrationStartLocation(): string
    {
        return Config::get(self::REGISTRATION_START_LOCATION);
    }

    public static function getChunksStoragePath(): string
    {
        return Config::get(self::CHUNKS_STORAGE_PATH) ?? '/opt/mam/chunks';
    }

    public static function getImagesStoragePath(): string
    {
        return Config::get(self::IMAGES_STORAGE_PATH) ?? '/opt/mam/images';
    }

    public static function getAircraftTypeResourcesStoragePath(): string
    {
        return Config::get(self::AIRCRAFT_TYPE_RESOURCES_STORAGE_PATH) ?? '/opt/mam/aircraftTypeResources';
    }

    public static function getAircraftTypeResourcesLimitMb(): int
    {
        return (int)(Config::get(self::AIRCRAFT_TYPE_RESOURCES_LIMIT_MB) ?? 10240);
    }

    public static function getAcarsReleasesPath(): string
    {
        return Config::get(self::ACARS_RELEASES_PATH) ?? '/opt/mam/acars-releases';
    }

    public static function getAcarsInstallerName(): string
    {
        return Config::get(self::ACARS_INSTALLER_NAME) ?? 'Setup.exe';
    }

    public static function getTokenLifeH(): int
    {
        return (int) Config::get(self::TOKEN_LIFE_H) ?? 24;
    }

    public static function getCharterRatio(): float
    {
        return (float) Config::get(self::CHARTER_RATIO) ?? 0.1;
    }

    public static function getAirlineName(): string
    {
        return Config::get(self::AIRLINE_NAME) ?? 'AirlineName';
    }

    public static function getNoReplyMail(): string
    {
        return Config::get(self::NO_REPLY_MAIL) ?? 'no-reply@airlinename.com';
    }

    public static function getSupportMail(): string
    {
        return Config::get(self::SUPPORT_MAIL) ?? 'support@airlinename.com';
    }

    public static function getOperationsMail(): string
    {
        return Config::get(self::OPERATIONS_MAIL) ?? 'operations@airlinename.com';
    }

    /**
     * Public base URL of the site (e.g. https://www.example.com), without trailing slash.
     * Used to build absolute links from console commands.
     *
     * @return string|null Base URL or null if not configured
     */
    public static function getSiteUrl(): ?string
    {
        $value = Config::get(self::SITE_URL);
        return !empty($value) ? rtrim($value, '/') : null;
    }

    public static function getXUrl(): ?string
    {
        return Config::get(self::X_URL);
    }

    public static function getInstagramUrl(): ?string
    {
        return Config::get(self::INSTAGRAM_URL);
    }

    public static function getFacebookUrl(): ?string
    {
        return Config::get(self::FACEBOOK_URL);
    }

    /**
     * Get the email address for statistics notifications.
     *
     * @return string|null Email address or null if not configured
     */
    public static function getStatisticsEmail(): ?string
    {
        $value = Config::get(self::STATISTICS_EMAIL_LIST);
        return !empty($value) ? $value : null;
    }

    /**
     * Get the language for statistics emails.
     *
     * @return string Language code (e.g., 'en', 'es')
     */
    public static function getStatisticsEmailLanguage(): string
    {
        $value = Config::get(self::STATISTICS_EMAIL_LANGUAGE);
        return !empty($value) ? $value : 'en';
    }

    /**
     * Get the Discord webhook URL for statistics notifications.
     *
     * @return string|null Webhook URL or null if not configured
     */
    public static function getDiscordWebhookUrl(): ?string
    {
        $value = Config::get(self::DISCORD_WEBHOOK_URL);
        return !empty($value) ? $value : null;
    }

    public static function getPaxAdultWeightKg(): int
    {
        return (int)(Config::get(self::PAX_ADULT_WEIGHT_KG) ?? 84);
    }

    public static function getPaxChildWeightKg(): int
    {
        return (int)(Config::get(self::PAX_CHILD_WEIGHT_KG) ?? 35);
    }

    public static function getPaxCheckedBaggageKg(): int
    {
        return (int)(Config::get(self::PAX_CHECKED_BAGGAGE_KG) ?? 13);
    }

    public static function getPaxOccCargoMin(): int
    {
        return (int)(Config::get(self::PAX_OCC_CARGO_MIN) ?? 60);
    }

    public static function getPaxOccCargoMax(): int
    {
        return (int)(Config::get(self::PAX_OCC_CARGO_MAX) ?? 90);
    }

    public static function getPaxOccHighMin(): int
    {
        return (int)(Config::get(self::PAX_OCC_HIGH_MIN) ?? 50);
    }

    public static function getPaxOccHighMax(): int
    {
        return (int)(Config::get(self::PAX_OCC_HIGH_MAX) ?? 85);
    }

    public static function getPaxOccLowMin(): int
    {
        return (int)(Config::get(self::PAX_OCC_LOW_MIN) ?? 40);
    }

    public static function getPaxOccLowMax(): int
    {
        return (int)(Config::get(self::PAX_OCC_LOW_MAX) ?? 80);
    }

    public static function getPaxBagsRatioMin(): int
    {
        return (int)(Config::get(self::PAX_BAGS_RATIO_MIN) ?? 20);
    }

    public static function getPaxBagsRatioMax(): int
    {
        return (int)(Config::get(self::PAX_BAGS_RATIO_MAX) ?? 35);
    }

}
