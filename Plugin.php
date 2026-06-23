<?php

namespace Quendistudio\Support;

use App;
use Illuminate\Foundation\AliasLoader;

use Quendistudio\Support\Models\Ticket;
use System\Classes\PluginBase;
use Backend;
use Event;

use Quendistudio\Support\Classes\SupportMailHtml;
use Quendistudio\Support\Classes\SupportRichEditorUpload;
use Quendistudio\Support\Console\MigrateSupportInlineImages;
use Quendistudio\Support\FormWidgets\TicketMessages;
use Quendistudio\Support\FormWidgets\TicketToolbar;
use Quendistudio\Support\Listeners\EmailSupportTeam;
use Quendistudio\Support\Listeners\ReplyEmail;
use Quendistudio\Support\Listeners\TicketWasClosedEmail;
use Quendistudio\Support\Models\Settings;

/**
 * Support Plugin Information File
 */
class Plugin extends PluginBase
{

    /**
     * Returns information about this plugin.
     *
     * @return array
     */
    public function pluginDetails()
    {
        return [
            'name'        => 'quendistudio.support::lang.plugin.name',
            'description' => 'quendistudio.support::lang.plugin.description',
            'author'      => 'Quendistudio',
            'icon'        => 'icon-life-ring',
            'replaces'    => ['Renatio.Support' => '<= 1.0.1'],
        ];
    }

    /**
     * Boot plugin
     */
    public function boot()
    {
        Event::listen('backend.widgets.uploadable.onUpload', function ($widget) {
            return SupportRichEditorUpload::handle($widget);
        });

        Event::listen('mailer.prepareSend', function ($mailer, $view, $message, $data) {
            $templates = [
                'quendistudio.support::mail.new_ticket',
                'quendistudio.support::mail.new_reply',
            ];

            if (!in_array($view, $templates, true)) {
                return;
            }

            $html = $message->getSymfonyMessage()->getHtmlBody();
            if (!$html) {
                return;
            }

            $message->html(SupportMailHtml::embedInlineImages($html, $message));
        });

        if ($this->app->runningInBackend()) {
            $this->extendNavigation();

            Event::listen('ticket.afterCreate', EmailSupportTeam::class);
            Event::listen('ticket.wasClosed', TicketWasClosedEmail::class);
            Event::listen('ticket.newReply', ReplyEmail::class);
        }
    }

    public function register()
    {
        $this->registerConsoleCommand('support.migrate-inline-images', MigrateSupportInlineImages::class);

        // Instantiate the AliasLoader
        $aliasLoader = AliasLoader::getInstance();

        // Register the aliases provided by the packages used by your plugin
        $aliasLoader->alias('Purify', \Stevebauman\Purify\Facades\Purify::class);

        // Register the service providers provided by the packages used by your plugin
        App::register(\Stevebauman\Purify\PurifyServiceProvider::class);
    }

    /**
     * Register backend navigation.
     *
     * @return array
     */
    public function registerNavigation()
    {
        return [
            'support' => [
                'label'       => 'quendistudio.support::lang.navigation.support',
                'icon'        => 'icon-life-ring',
                'url'         => Backend::url('quendistudio/support/tickets'),
                'permissions' => ['quendistudio.support.*'],
                'order'       => 600,
                'sideMenu'    => [
                    'tickets'        => [
                        'label'       => 'quendistudio.support::lang.navigation.tickets',
                        'icon'        => 'icon-ticket',
                        'url'         => Backend::url('quendistudio/support/tickets'),
                        'permissions' => ['quendistudio.support.access_tickets']
                    ],
                    'tickettypes'    => [
                        'label'       => 'quendistudio.support::lang.navigation.ticket_types',
                        'icon'        => 'icon-list',
                        'url'         => Backend::url('quendistudio/support/tickettypes'),
                        'permissions' => ['quendistudio.support.access_ticket_types']
                    ],
                    'ticketstatuses' => [
                        'label'       => 'quendistudio.support::lang.navigation.ticket_statuses',
                        'icon'        => 'icon-check-square',
                        'url'         => Backend::url('quendistudio/support/ticketstatuses'),
                        'permissions' => ['quendistudio.support.access_ticket_statuses']
                    ]
                ]
            ],
        ];
    }

    /**
     * Register permissions.
     *
     * @return array
     */
    public function registerPermissions()
    {
        return [
            'quendistudio.support.access_settings'        => [
                'label' => 'quendistudio.support::lang.permissions.settings',
                'tab'   => 'quendistudio.support::lang.permissions.tab'
            ],
            'quendistudio.support.access_tickets'         => [
                'label' => 'quendistudio.support::lang.permissions.tickets',
                'tab'   => 'quendistudio.support::lang.permissions.tab'
            ],
            'quendistudio.support.access_other_tickets'   => [
                'label' => 'quendistudio.support::lang.permissions.other_tickets',
                'tab'   => 'quendistudio.support::lang.permissions.tab'
            ],
            'quendistudio.support.access_ticket_types'    => [
                'label' => 'quendistudio.support::lang.permissions.ticket_types',
                'tab'   => 'quendistudio.support::lang.permissions.tab'
            ],
            'quendistudio.support.access_ticket_statuses' => [
                'label' => 'quendistudio.support::lang.permissions.ticket_statuses',
                'tab'   => 'quendistudio.support::lang.permissions.tab'
            ],
        ];
    }

    /**
     * Register form widgets
     *
     * @return array
     */
    public function registerFormWidgets()
    {
        return [
            TicketToolbar::class  => [
                'label' => 'quendistudio.support::lang.ticket.toolbar',
                'code'  => 'ticket_toolbar'
            ],
            TicketMessages::class => [
                'label' => 'quendistudio.support::lang.ticket.messages',
                'code'  => 'ticket_messages'
            ]
        ];
    }

    /**
     * Register mail templates
     *
     * @return array
     */
    public function registerMailTemplates()
    {
        return [
            'quendistudio.support::mail.new_ticket'    => 'quendistudio.support::lang.mail.new_ticket',
            'quendistudio.support::mail.new_reply'     => 'quendistudio.support::lang.mail.new_reply',
            'quendistudio.support::mail.ticket_closed' => 'quendistudio.support::lang.mail.ticket_closed',
        ];
    }

    /**
     * Register settings.
     *
     * @return array
     */
    public function registerSettings()
    {
        return [
            'settings' => [
                'label'       => 'quendistudio.support::lang.settings.label',
                'description' => 'quendistudio.support::lang.settings.description',
                'category'    => 'QuendiStudio Plugins',
                'icon'        => 'icon-life-ring',
                'class'       => Settings::class,
                'order'       => 500,
                'keywords'    => 'support help',
                'permissions' => ['quendistudio.support.access_settings']
            ]
        ];
    }

    /**
     * Extend inbox navigation
     */
    protected function extendNavigation()
    {
        Event::listen('backend.menu.extendItems', function ($manager) {
            $openCount = Ticket::getOpenedCount();

            if ($openCount) {
                $manager->addSideMenuItems('Quendistudio.Support', 'support', [
                    'tickets' => [
                        'counter' => $openCount,
                    ]
                ]);
            }
        });
    }

}
