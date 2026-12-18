<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Feedback;
use App\Models\ServiceRequest;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_contact_form_stores_message_and_notifies_staff(): void
    {
        $admin = $this->makeUser('support_agent');

        $this->post('/contact', [
            'name' => 'فرستنده آزمایشی',
            'email' => 'sender@example.test',
            'subject' => 'پرسش درباره محصول',
            'message' => 'سلام، درباره محصولات شما سوالی دارم.',
        ])->assertRedirect(route('contact'));

        $message = ContactMessage::firstOrFail();
        $this->assertSame('new', $message->status);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $admin->id, 'type' => 'contact']);
    }

    public function test_contact_form_honeypot_silently_discards_spam(): void
    {
        $this->post('/contact', [
            'name' => 'Spammer', 'email' => 'spam@example.test', 'message' => 'buy cheap stuff online', 'website' => 'http://spam.test',
        ])->assertRedirect();
        $this->assertSame(0, ContactMessage::count());
    }

    public function test_guest_can_submit_feedback_and_receives_tracking_code(): void
    {
        $this->post('/feedback', [
            'type' => 'suggestion',
            'subject' => 'پیشنهاد آزمایشی',
            'body' => 'این یک متن بازخورد آزمایشی برای بررسی مسیر ثبت است.',
            'name' => 'کاربر مهمان',
            'email' => 'guest@example.test',
        ])->assertRedirect();

        $feedback = Feedback::firstOrFail();
        $this->assertStringStartsWith('FB-', $feedback->tracking_code);
        $this->get(route('feedback.thanks', $feedback->tracking_code))->assertOk();
    }

    public function test_feedback_validation_rejects_short_body(): void
    {
        $this->post('/feedback', [
            'type' => 'suggestion', 'subject' => 'کوتاه', 'body' => 'کوتاه', 'name' => 'الف', 'email' => 'a@b.test',
        ])->assertSessionHasErrors('body');
        $this->assertSame(0, Feedback::count());
    }

    public function test_guest_can_submit_on_site_service_request(): void
    {
        $this->post('/on-site-service', [
            'organization_type' => 'school',
            'organization_name' => 'مدرسه آزمایشی',
            'name' => 'مدیر مدرسه',
            'phone' => '09121112233',
            'city' => 'یزد',
            'services' => ['installation', 'training'],
            'preferred_contact' => 'phone',
            'description' => 'نیاز به نصب و آموزش داریم.',
        ])->assertRedirect();

        $request = ServiceRequest::firstOrFail();
        $this->assertSame('new', $request->status);
        $this->assertStringStartsWith('SR-', $request->tracking_code);
        $this->assertDatabaseHas('service_request_events', ['service_request_id' => $request->id, 'status' => 'new']);
        $this->get(route('service-requests.thanks', $request->tracking_code))->assertOk();
    }

    public function test_customer_can_create_ticket_and_only_owner_or_staff_can_view_it(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();

        $this->actingAs($owner)->post('/dashboard/tickets', [
            'subject' => 'مشکل در نصب نرم‌افزار',
            'priority' => 'normal',
            'body' => 'هنگام نصب پیام خطا دریافت می‌کنم. لطفاً راهنمایی کنید.',
        ])->assertRedirect();

        $ticket = Ticket::firstOrFail();
        $this->assertSame($owner->id, $ticket->user_id);
        $this->assertSame('open', $ticket->status);
        $this->assertSame(1, $ticket->messages()->count());

        $this->actingAs($owner)->get(route('dashboard.tickets.show', $ticket))->assertOk();
        $this->actingAs($other)->get(route('dashboard.tickets.show', $ticket))->assertForbidden();
        $this->actingAs($other)->post(route('dashboard.tickets.reply', $ticket), ['body' => 'تلاش برای نفوذ'])->assertForbidden();
    }

    public function test_owner_reply_and_staff_reply_update_ticket_and_notify(): void
    {
        $owner = $this->makeUser();
        $agent = $this->makeUser('support_agent');

        $this->actingAs($owner)->post('/dashboard/tickets', [
            'subject' => 'پرسش پشتیبانی', 'priority' => 'normal', 'body' => 'متن اولیه تیکت برای بررسی.',
        ]);
        $ticket = Ticket::firstOrFail();

        $this->actingAs($owner)->post(route('dashboard.tickets.reply', $ticket), ['body' => 'پیام تکمیلی مشتری'])
            ->assertRedirect();
        $this->assertSame(2, $ticket->messages()->where('is_internal_note', false)->count());
        $this->assertDatabaseHas('user_notifications', ['user_id' => $agent->id, 'type' => 'ticket']);

        $this->actingAs($agent)->post(route('admin.tickets.reply', $ticket), ['body' => 'پاسخ کارشناس پشتیبانی'])
            ->assertRedirect();
        $this->assertSame('answered', $ticket->fresh()->status);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $owner->id, 'type' => 'ticket']);

        // Internal notes do not notify the customer and are not visible in the customer panel.
        $this->actingAs($agent)->post(route('admin.tickets.reply', $ticket), [
            'body' => 'یادداشت داخلی محرمانه کارشناس', 'is_internal_note' => 1,
        ])->assertRedirect();
        $this->assertDatabaseHas('ticket_messages', ['ticket_id' => $ticket->id, 'is_internal_note' => true]);
    }

    public function test_customer_can_update_profile_and_addresses(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->put(route('dashboard.profile.update'), [
            'name' => 'نام تازه', 'email' => $user->email, 'phone' => '09120001122', 'city' => 'یزد',
        ])->assertRedirect();
        $this->assertSame('نام تازه', $user->fresh()->name);

        $this->actingAs($user)->post(route('dashboard.addresses.store'), [
            'recipient_name' => 'گیرنده', 'phone' => '09120001122', 'city' => 'یزد', 'address' => 'نشانی آزمایشی',
        ])->assertRedirect();
        $this->assertSame(1, $user->addresses()->count());
    }
}
