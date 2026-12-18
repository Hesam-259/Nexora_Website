<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function view(User $user, Ticket $ticket): bool
    {
        return $ticket->user_id === $user->id || $user->hasPermission('tickets.view');
    }

    public function reply(User $user, Ticket $ticket): bool
    {
        return $ticket->user_id === $user->id || $user->hasPermission('tickets.manage');
    }

    public function manage(User $user, Ticket $ticket): bool
    {
        return $user->hasPermission('tickets.manage');
    }
}
