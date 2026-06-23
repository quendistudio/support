<?php

namespace Quendistudio\Support\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Model;
use Winter\Storm\Database\Traits\Validation;

/**
 * Class TicketStatus
 * @package Quendistudio\Support\Models
 */
class TicketStatus extends Model
{

    use Validation;
    use SoftDeletes;

    /**
     * @var string
     */
    public $table = 'quendistudio_support_ticket_statuses';

    /**
     * @var array
     */
    protected $fillable = ['name', 'is_active'];

    /**
     * @var array
     */
    public $attributeNames = [
        'name'      => 'quendistudio.support::lang.field.name',
        'is_active' => 'quendistudio.support::lang.field.is_active'
    ];

    /**
     * @var array
     */
    public $rules = [
        'name'      => 'required|max:50',
        'is_active' => 'boolean'
    ];

    /**
     * @var array
     */
    public $belongsToMany = [
        'tickets' => [Ticket::class]
    ];

    /**
     * @param $query
     * @return mixed
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * @return mixed
     */
    public static function getActiveList()
    {
        return self::active()->get()->lists('name', 'id');
    }

}
