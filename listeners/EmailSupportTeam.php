<?php

namespace Quendistudio\Support\Listeners;

use Illuminate\Mail\Mailer;
use Quendistudio\Support\Classes\SupportMailTranslator;
use Quendistudio\Support\Models\Settings;
use Quendistudio\Support\Models\Ticket;

/**
 * Class EmailSupportTeam
 * @package Quendistudio\Support\Listeners
 */
class EmailSupportTeam
{

    /**
     * @var Settings
     */
    private $settings;

    /**
     * @var Mailer
     */
    private $mailer;

    /**
     * @param Mailer $mailer
     * @param Settings $settings
     */
    public function __construct(Mailer $mailer, Settings $settings)
    {
        $this->mailer = $mailer;
        $this->settings = $settings->instance();
    }

    /**
     * @param Ticket $ticket
     */
    public function handle(Ticket $ticket)
    {
        foreach ($this->settings->getSupportTeamRecipients() as $member) {
            $data = [
                'name'   => $member['name'],
                'owner'  => $ticket->user->full_name,
                'ticket' => $ticket,
                'url'    => $ticket->getUrl(),
            ];

            $data = SupportMailTranslator::mergeMailData($data, 'new_ticket');

            $this->mailer->queue('quendistudio.support::mail.new_ticket', $data, function ($message) use ($member) {
                $message->to($member['email'], $member['name']);
            });
        }
    }

}
