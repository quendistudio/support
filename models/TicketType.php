<?php

namespace Quendistudio\Support\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Model;
use Winter\Storm\Database\Traits\Validation;

/**
 * Class TicketType
 * @package Quendistudio\Support\Models
 */
class TicketType extends Model
{

    use Validation;
    use SoftDeletes;

    /**
     * @var string
     */
    public $table = 'quendistudio_support_ticket_types';

    /**
     * @var array
     */
    protected $fillable = ['name', 'description', 'is_active'];

    /**
     * @var array
     */
    public $attributeNames = [
        'name'        => 'quendistudio.support::lang.field.name',
        'description' => 'quendistudio.support::lang.field.description',
        'is_active'   => 'quendistudio.support::lang.field.is_active'
    ];

    /**
     * @var array
     */
    public $rules = [
        'name'        => 'required|max:100',
        'description' => 'max:255',
        'is_active'   => 'boolean'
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

}
