<?php

namespace Quendistudio\Support\Listeners;

use Backend\Models\User;
use Illuminate\Mail\Mailer;
use Quendistudio\Support\Classes\SupportMailTranslator;
use Quendistudio\Support\Models\Settings;
use Quendistudio\Support\Models\Ticket;

/**
 * Class TicketWasClosedEmail
 * @package Quendistudio\Support\Listeners
 */
class TicketWasClosedEmail
{

    /**
     * @var Mailer
     */
    private $mailer;

    /**
     * @var Settings
     */
    private $settings;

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
     * @param User|null $closedBy
     */
    public function handle(Ticket $ticket, ?User $closedBy = null)
    {
        $this->isClosedByOwner($ticket, $closedBy)
            ? $this->sendEmailToSupport($ticket)
            : $this->sendEmailToOwner($ticket);
    }

    /**
     * @param Ticket $ticket
     */
    private function sendEmailToOwner(Ticket $ticket)
    {
        $email = $ticket->user->email;
        $name = $ticket->user->full_name;

        $data = [
            'name'   => $name,
            'ticket' => $ticket,
            'url'    => $ticket->getUrl(),
        ];

        $data = SupportMailTranslator::mergeMailData($data, 'ticket_closed');

        $this->mailer->queue('quendistudio.support::mail.ticket_closed', $data, function ($message) use ($email, $name) {
            $message->to($email, $name);
        });
    }

    /**
     * @param Ticket $ticket
     */
    private function sendEmailToSupport(Ticket $ticket)
    {
        foreach ($this->settings->getSupportTeamRecipients() as $member) {
            $data = [
                'name'   => $member['name'],
                'owner'  => $ticket->user->full_name,
                'ticket' => $ticket,
                'url'    => $ticket->getUrl(),
            ];

            $data = SupportMailTranslator::mergeMailData($data, 'ticket_closed');

            $this->mailer->queue('quendistudio.support::mail.ticket_closed', $data, function ($message) use ($member) {
                $message->to($member['email'], $member['name']);
            });
        }
    }

    /**
     * @param Ticket $ticket
     * @param User|null $closedBy
     * @return bool
     */
    protected function isClosedByOwner(Ticket $ticket, ?User $closedBy): bool
    {
        return $closedBy && (int) $ticket->user_id === (int) $closedBy->id;
    }

}
