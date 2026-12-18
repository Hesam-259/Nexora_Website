<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketPrivacyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
    }

    private function makeTicket(User $owner): Ticket
    {
        $this->actingAs($owner)->post('/dashboard/tickets', [
            'subject' => 'تیکت آزمون حریم خصوصی', 'priority' => 'normal', 'body' => 'متن اولیه تیکت مشتری.',
        ])->assertRedirect();

        return Ticket::latest('id')->firstOrFail();
    }

    public function test_customer_sees_normal_reply_but_never_internal_notes(): void
    {
        $owner = $this->makeUser();
        $agent = $this->makeUser('support_agent');
        $ticket = $this->makeTicket($owner);

        $this->actingAs($agent)->post(route('admin.tickets.reply', $ticket), ['body' => 'پاسخ عادی برای مشتری'])->assertRedirect();
        $this->actingAs($agent)->post(route('admin.tickets.reply', $ticket), [
            'body' => 'یادداشت داخلی فوق محرمانه', 'is_internal_note' => 1,
        ])->assertRedirect();

        $this->actingAs($owner)->get(route('dashboard.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('پاسخ عادی برای مشتری')
            ->assertDontSee('یادداشت داخلی فوق محرمانه');

        // Staff can still view the internal note.
        $this->actingAs($agent)->get(route('admin.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('یادداشت داخلی فوق محرمانه');
    }

    public function test_customer_reply_cannot_be_marked_as_internal_note(): void
    {
        $owner = $this->makeUser();
        $ticket = $this->makeTicket($owner);

        $this->actingAs($owner)->post(route('dashboard.tickets.reply', $ticket), [
            'body' => 'تلاش برای ساخت یادداشت داخلی', 'is_internal_note' => 1,
        ])->assertRedirect();

        $message = TicketMessage::where('body', 'تلاش برای ساخت یادداشت داخلی')->firstOrFail();
        $this->assertFalse($message->is_internal_note);
    }

    public function test_internal_note_attachments_are_private_and_attachments_use_authorised_routes(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();
        $agent = $this->makeUser('support_agent');
        $ticket = $this->makeTicket($owner);

        Storage::disk('local')->put('attachments/2026/01/public.txt', 'public attachment');
        Storage::disk('local')->put('attachments/2026/01/internal.txt', 'internal secret attachment');

        $publicMessage = $ticket->messages()->create([
            'user_id' => $owner->id, 'body' => 'پیام عمومی', 'is_internal_note' => false,
            'attachments' => [['path' => 'attachments/2026/01/public.txt', 'name' => 'public.txt', 'size' => 17, 'mime' => 'text/plain']],
        ]);
        $internalMessage = $ticket->messages()->create([
            'user_id' => $agent->id, 'body' => 'یادداشت داخلی', 'is_internal_note' => true,
            'attachments' => [['path' => 'attachments/2026/01/internal.txt', 'name' => 'internal.txt', 'size' => 25, 'mime' => 'text/plain']],
        ]);

        // Owner downloads a normal attachment through the authorised route.
        $this->actingAs($owner)->get(route('dashboard.tickets.attachment', [$ticket, $publicMessage->id, 0]))->assertOk();
        // Owner cannot download an attachment that belongs to an internal note.
        $this->actingAs($owner)->get(route('dashboard.tickets.attachment', [$ticket, $internalMessage->id, 0]))->assertNotFound();
        // Another customer cannot download anything from this ticket.
        $this->actingAs($other)->get(route('dashboard.tickets.attachment', [$ticket, $publicMessage->id, 0]))->assertForbidden();
        // Staff can download the internal attachment.
        $this->actingAs($agent)->get(route('admin.tickets.attachment', [$ticket, $internalMessage->id, 0]))->assertOk();
        // A customer cannot use the admin attachment route.
        $this->actingAs($owner)->get(route('admin.tickets.attachment', [$ticket, $internalMessage->id, 0]))->assertForbidden();
    }
}
