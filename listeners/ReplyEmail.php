<?php

namespace Quendistudio\Support\Listeners;

use Illuminate\Mail\Mailer;
use Quendistudio\Support\Classes\SupportMailTranslator;
use Quendistudio\Support\Models\Settings;
use Quendistudio\Support\Models\Ticket;

/**
 * Class ReplyEmail
 * @package Quendistudio\Support\Listeners
 */
class ReplyEmail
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
        $lastMessage = $ticket->messages->last();

        $toSupport = $this->isToSupportTeam($ticket, $lastMessage);

        $toSupport ? $this->sendEmailToSupport($ticket, $lastMessage) : $this->sendMailToOwner($ticket, $lastMessage);
    }

    /**
     * @param Ticket $ticket
     * @param $lastMessage
     */
    private function sendEmailToSupport(Ticket $ticket, $lastMessage)
    {
        foreach ($this->settings->getSupportTeamRecipients() as $member) {
            $data = [
                'name'   => $member['name'],
                'ticket' => $ticket,
                'reply'  => $lastMessage->reply,
                'url'    => $ticket->getUrl(),
            ];

            $data = SupportMailTranslator::mergeMailData($data, 'new_reply');

            $this->mailer->queue('quendistudio.support::mail.new_reply', $data, function ($message) use ($member) {
                $message->to($member['email'], $member['name']);
            });
        }
    }

    /**
     * @param Ticket $ticket
     * @param $lastMessage
     */
    private function sendMailToOwner(Ticket $ticket, $lastMessage)
    {
        $email = $ticket->user->email;
        $name = $ticket->user->full_name;

        $data = [
            'name'   => $name,
            'ticket' => $ticket,
            'reply'  => $lastMessage->reply,
            'url'    => $ticket->getUrl(),
        ];

        $data = SupportMailTranslator::mergeMailData($data, 'new_reply');

        $this->mailer->queue('quendistudio.support::mail.new_reply', $data, function ($message) use ($email, $name) {
            $message->to($email, $name);
        });
    }

    /**
     * @param Ticket $ticket
     * @param $lastMessage
     * @return bool
     */
    protected function isToSupportTeam(Ticket $ticket, $lastMessage)
    {
        return $ticket->user_id == $lastMessage->user_id;
    }

}
