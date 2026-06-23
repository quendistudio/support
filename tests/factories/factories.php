<?php

use Backend\Models\User;
use Quendistudio\Support\Models\TicketType;

use Quendistudio\Support\Models\Ticket;
use Quendistudio\Support\Models\TicketMessage;

$faker->locale('en_US');

$users = User::all();
$types = TicketType::all();

$factory(Ticket::class, [
    'user'       => $faker->randomElement($users->lists('id')),
    'type'       => $faker->randomElement($types->lists('id')),
    'subject'    => $faker->sentence,
    'content'    => $faker->text,
    'is_closed'  => $faker->boolean(),
    'created_at' => $faker->dateTimeThisMonth()
]);

$factory(TicketMessage::class, [
    'user'       => $faker->randomElement($users->lists('id')),
    'ticket'     => 'factory:' . Ticket::class,
    'reply'      => $faker->text,
    'created_at' => $faker->dateTimeThisMonth()
]);