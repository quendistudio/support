<?php

namespace Quendistudio\Support\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Event;
use Model;
use Winter\Storm\Database\Traits\Purgeable;
use Winter\Storm\Database\Traits\Validation;

use Backend\Models\User;
use Quendistudio\Support\Behaviors\TicketModel;
use Quendistudio\Support\Classes\SupportInlineImage;
use System\Models\File;

/**
 * Class Ticket
 * @package Quendistudio\Support\Models
 */
class Ticket extends Model
{

    use Validation;
    use SoftDeletes;
    use Purgeable;

    /**
     * @var string
     */
    public $table = 'quendistudio_support_tickets';

    /**
     * @var array
     */
    public $implement = [
        TicketModel::class
    ];

    /**
     * @var array
     */
    protected $fillable = ['subject', 'type', 'content'];

    /**
     * @var array
     */
    public $attributeNames = [
        'subject' => 'quendistudio.support::lang.field.subject',
        'type'    => 'quendistudio.support::lang.field.type',
        'content' => 'quendistudio.support::lang.field.content'
    ];

    /**
     * @var array
     */
    public $rules = [
        'subject' => 'required|max:255',
        'type'    => 'required',
        'content' => 'required'
    ];

    /**
     * @var array
     */
    protected $dates = ['status_updated_at'];

    /**
     * @var array
     */
    public $purgeable = ['ticket_toolbar', 'ticket_messages', 'reply'];

    /**
     * @var array
     */
    public $hasMany = [
        'messages' => [TicketMessage::class]
    ];

    /**
     * @var array
     */
    public $belongsTo = [
        'user'   => [User::class],
        'status' => [TicketStatus::class],
        'type'   => [TicketType::class, 'scope' => 'active']
    ];

    /**
     * @var array
     */
    public $attachMany = [
        'attachments'   => [File::class, 'public' => false],
        'inline_images' => [File::class, 'public' => false],
    ];

    /**
     * @param string $value
     */
    public function setContentAttribute($value)
    {
        $value = \Purify::clean(trim($value));
        $value = SupportInlineImage::rewriteMediaUrlsInHtml($value);
        $this->attributes['content'] = $value;
    }

    /**
     * @return void
     */
    public function beforeCreate()
    {
        $this->setDefaults();
    }

    /**
     * @return void
     */
    public function afterCreate()
    {
        SupportInlineImage::attachStagedToTicket($this);

        Event::fire('ticket.afterCreate', [$this]);
    }

    /**
     * @return void
     */
    public function afterDelete()
    {
        $this->deleteAttachments();
    }

    /**
     * @param $query
     */
    public function scopeClosed($query)
    {
        $query->where('is_closed', true);
    }

    /**
     * @param $query
     */
    public function scopeOpened($query)
    {
        $query->where('is_closed', false);
    }

    /**
     * @param $fields
     * @param null $context
     */
    public function filterFields($fields, $context = null)
    {
        if ($this->isAllowedToUpdate($context)) {
            foreach ($fields as $field) {
                $field->disabled = true;
            }
        }
    }

}
