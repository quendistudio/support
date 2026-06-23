<?php

namespace Quendistudio\Support\Models;

use Backend\Facades\BackendAuth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Model;
use Quendistudio\Support\Classes\SupportInlineImage;
use Winter\Storm\Database\Traits\Validation;

use Backend\Models\User;

/**
 * Class TicketMessage
 * @package Quendistudio\Support\Models
 */
class TicketMessage extends Model
{

    use Validation;
    use SoftDeletes;

    /**
     * @var string
     */
    public $table = 'quendistudio_support_ticket_messages';

    /**
     * @var array
     */
    protected $fillable = ['user', 'ticket', 'reply'];

    /**
     * @var array
     */
    public $attributeNames = [
        'user'   => 'quendistudio.support::lang.field.user',
        'ticket' => 'quendistudio.support::lang.field.ticket',
        'reply'  => 'quendistudio.support::lang.field.reply'
    ];

    /**
     * @var array
     */
    public $rules = [
        'user'   => 'required',
        'ticket' => 'required',
        'reply'  => 'required'
    ];

    /**
     * @var array
     */
    public $belongsTo = [
        'user'   => [User::class],
        'ticket' => [Ticket::class]
    ];

    /**
     * @param string $value
     */
    public function setReplyAttribute($value)
    {
        $value = \Purify::clean(trim($value));
        $value = SupportInlineImage::rewriteMediaUrlsInHtml($value);
        $this->attributes['reply'] = $value;
    }

    /**
     * @return bool
     */
    public function isOwner()
    {
        return $this->user->id == BackendAuth::getUser()->id;
    }

}
