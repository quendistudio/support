<?php

namespace Quendistudio\Support\Classes;

use App;
use Lang;
use Quendistudio\Support\Models\Settings;

/**
 * Resolves translated strings for outbound support mail templates.
 */
class SupportMailTranslator
{
    /**
     * @return string
     */
    public static function resolveLocale(): string
    {
        $setting = Settings::instance()->mail_locale ?? 'en';

        if ($setting === 'app') {
            return config('app.locale', 'en');
        }

        return $setting;
    }

    /**
     * @param string $key Dot path under lang.mail.templates (e.g. new_ticket.subject)
     * @param array $replace
     * @return string
     */
    public static function translate(string $key, array $replace = []): string
    {
        $previous = App::getLocale();

        App::setLocale(self::resolveLocale());

        try {
            return Lang::get('quendistudio.support::lang.mail.templates.' . $key, $replace);
        } finally {
            App::setLocale($previous);
        }
    }

    /**
     * @param array $data
     * @param string $template new_ticket|new_reply|ticket_closed
     * @param array $replace
     * @return array
     */
    public static function mergeMailData(array $data, string $template, array $replace = []): array
    {
        $ctx = array_merge($data, $replace);
        $ticket = $ctx['ticket'] ?? null;
        $ticketId = $ticket ? $ticket->id : ($ctx['id'] ?? '');
        $ticketSubject = $ticket ? $ticket->subject : ($ctx['subject'] ?? '');
        $url = $ctx['url'] ?? '';
        $name = $ctx['name'] ?? '';

        $data['mail_greeting'] = self::translate($template . '.greeting', ['name' => $name]);

        switch ($template) {
            case 'new_ticket':
                $owner = $ctx['owner'] ?? '';
                $data['mail_subject'] = self::translate('new_ticket.subject', [
                    'subject' => $ticketSubject,
                    'id'      => $ticketId,
                ]);
                $data['mail_intro'] = self::translate('new_ticket.intro', [
                    'owner' => $owner,
                    'id'    => $ticketId,
                ]);
                $data['mail_intro_html'] = self::translate('new_ticket.intro_html', [
                    'owner' => $owner,
                    'id'    => $ticketId,
                    'url'   => $url,
                ]);
                break;

            case 'new_reply':
                $data['mail_subject'] = self::translate('new_reply.subject', [
                    'subject' => $ticketSubject,
                ]);
                $data['mail_intro'] = self::translate('new_reply.intro', [
                    'id' => $ticketId,
                ]);
                $data['mail_intro_html'] = self::translate('new_reply.intro_html', [
                    'id'  => $ticketId,
                    'url' => $url,
                ]);
                break;

            case 'ticket_closed':
                $data['mail_subject'] = self::translate('ticket_closed.subject', [
                    'subject' => $ticketSubject,
                    'id'      => $ticketId,
                ]);

                if (!empty($ctx['owner'])) {
                    $data['mail_intro'] = self::translate('ticket_closed.intro_owner', [
                        'owner' => $ctx['owner'],
                        'id'    => $ticketId,
                    ]);
                    $data['mail_intro_html'] = self::translate('ticket_closed.intro_owner_html', [
                        'owner' => $ctx['owner'],
                        'id'    => $ticketId,
                        'url'   => $url,
                    ]);
                } else {
                    $data['mail_intro'] = self::translate('ticket_closed.intro_system', [
                        'id' => $ticketId,
                    ]);
                    $data['mail_intro_html'] = self::translate('ticket_closed.intro_system_html', [
                        'id'  => $ticketId,
                        'url' => $url,
                    ]);
                }
                break;
        }

        return $data;
    }
}
