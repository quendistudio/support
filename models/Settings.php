<?php

namespace Quendistudio\Support\Models;

use Backend\Models\User;
use Carbon\Carbon;
use Lang;
use Model;
use Winter\Storm\Exception\ValidationException;

/**
 * Class Settings
 * @package Quendistudio\Support\Models
 */
class Settings extends Model
{

    /**
     * @var array
     */
    public $implement = ['System.Behaviors.SettingsModel'];

    /**
     * @var string
     */
    public $settingsCode = 'quendistudio_support_settings';

    /**
     * @var string
     */
    public $settingsFields = 'fields.yaml';

    /**
     * @inheritdoc
     */
    public function initSettingsData()
    {
        foreach ($this->getDefaultSettings() as $key => $setting) {
            $this->{$key} = $setting;
        }
    }

    /**
     * @return array
     */
    public function getSupportTeamRecipients(): array
    {
        $team = $this->support_team ?? [];

        if (!empty($team)) {
            return $team;
        }

        return User::where('is_superuser', true)
            ->get()
            ->map(function (User $user) {
                return [
                    'name'  => $user->full_name,
                    'email' => $user->email,
                ];
            })
            ->all();
    }

    /**
     * @return void
     */
    public function beforeValidate()
    {
        if (!$this->datetime_format) {
            return;
        }

        try {
            Carbon::now()->format($this->datetime_format);
        } catch (\Throwable $e) {
            throw new ValidationException([
                'datetime_format' => Lang::get('quendistudio.support::lang.settings.invalid_datetime_format'),
            ]);
        }
    }

    /**
     * @return array
     */
    private function getDefaultSettings()
    {
        $defaults = [
            'mail_locale'     => 'en',
            'datetime_format' => 'Y-m-d H:i',
        ];

        $admin = User::first();

        if ($admin) {
            $defaults['support_team'] = [
                [
                    'name'  => $admin->full_name,
                    'email' => $admin->email,
                ],
            ];
        }

        return $defaults;
    }

}
