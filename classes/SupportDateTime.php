<?php

namespace Quendistudio\Support\Classes;

use Carbon\Carbon;
use Quendistudio\Support\Models\Settings;

/**
 * Formats ticket timestamps using Support regional settings.
 */
class SupportDateTime
{
    private const DEFAULT_FORMAT = 'Y-m-d H:i';

    /**
     * @param mixed $date
     * @param string|null $timezone When null, uses cms.backendTimezone
     * @return string
     */
    public static function format($date, ?string $timezone = null): string
    {
        if (!$date) {
            return '';
        }

        $format = self::resolveFormat(Settings::instance()->datetime_format);
        $timezone = $timezone ?: (config('cms.backendTimezone') ?: config('app.timezone'));

        if (!$date instanceof Carbon) {
            $date = Carbon::parse($date);
        }

        $date = $date->timezone($timezone);

        try {
            return $date->format($format);
        } catch (\Throwable $e) {
            return $date->format(self::DEFAULT_FORMAT);
        }
    }

    /**
     * @param string|null $format
     * @return string
     */
    public static function resolveFormat(?string $format): string
    {
        $format = $format ?: self::DEFAULT_FORMAT;

        try {
            Carbon::now()->format($format);
        } catch (\Throwable $e) {
            return self::DEFAULT_FORMAT;
        }

        return $format;
    }
}
