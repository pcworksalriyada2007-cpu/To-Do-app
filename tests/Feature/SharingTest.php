<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Share;
use App\Models\Task;
use App\Models\User;
use App\Notifications\ShareRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SharingTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->user = User::factory()->create(['name' => 'Ammar']);
        $this->actingAs($this->user);
        $this->task = $this->user->tasks()->create([
            'type' => 'have_to_do', 'title' => 'Call the bank', 'priority' => 'low', 'verb' => 'I open Claude',
        ]);
    }

    private function contact(array $attrs = []): Contact
    {
        return $this->user->contacts()->create($attrs + ['name' => 'Sara', 'email' => 'sara@example.com', 'phone' => '96891234567']);
    }

    // ----- Contacts -----

    public function test_contact_can_be_added_with_phone_normalized(): void
    {
        $this->post('/contacts', ['name' => 'Sara', 'phone' => '9123 4567'])->assertRedirect('/contacts');
        $this->post('/contacts', ['name' => 'Ali', 'phone' => '+44 7700 900123']);
        $this->post('/contacts', ['name' => 'Mona', 'phone' => '00968-9111-2222', 'email' => 'mona@example.com']);

        $this->assertSame(['96891234567', '447700900123', '96891112222'],
            Contact::orderBy('id')->pluck('phone')->all());
        $this->get('/contacts')->assertSee('+96891234567')->assertSee('mona@example.com');
    }

    public function test_contact_needs_email_or_phone_and_a_valid_phone(): void
    {
        $this->post('/contacts', ['name' => 'Nobody'])->assertSessionHasErrors('email');
        $this->post('/contacts', ['name' => 'Short', 'phone' => '12345'])->assertSessionHasErrors('phone');
        $this->post('/contacts', ['name' => 'Bad', 'email' => 'not-an-email'])->assertSessionHasErrors('email');
        $this->assertDatabaseCount('contacts', 0);
    }

    public function test_contact_can_be_edited_and_deleted(): void
    {
        $c = $this->contact();

        $this->put("/contacts/{$c->id}", ['name' => 'Sara A.', 'email' => '', 'phone' => '91234567']);
        $this->assertSame('Sara A.', $c->fresh()->name);
        $this->assertNull($c->fresh()->email);

        $this->delete("/contacts/{$c->id}")->assertRedirect('/contacts');
        $this->assertDatabaseCount('contacts', 0);
    }

    public function test_other_users_contacts_are_protected(): void
    {
        $other = User::factory()->create();
        $theirs = $other->contacts()->create(['name' => 'Their friend', 'email' => 'x@example.com']);

        $this->get('/contacts')->assertDontSee('Their friend');
        $this->get("/contacts/{$theirs->id}/edit")->assertNotFound();
        $this->put("/contacts/{$theirs->id}", ['name' => 'Hacked', 'email' => 'h@example.com'])->assertNotFound();
        $this->delete("/contacts/{$theirs->id}")->assertNotFound();

        // Can't share my task with their contact either.
        $this->post("/tasks/{$this->task->id}/shares", ['contact_id' => $theirs->id, 'channel' => 'email'])
            ->assertSessionHasErrors('contact_id');
        $this->assertDatabaseCount('shares', 0);
    }

    // ----- Sharing -----

    public function test_share_by_email_sends_to_the_contact(): void
    {
        $c = $this->contact();

        $this->post("/tasks/{$this->task->id}/shares", ['contact_id' => $c->id, 'channel' => 'email'])
            ->assertRedirect("/tasks/{$this->task->id}")
            ->assertSessionHas('status', 'Email sent to Sara.');

        $share = Share::firstOrFail();
        Notification::assertSentTo(new AnonymousNotifiable, ShareRequest::class,
            fn ($n, $channels, $notifiable) => $n->share->is($share) && isset($notifiable->routes['mail']['sara@example.com']));

        $mail = (new ShareRequest($share))->toMail(new AnonymousNotifiable);
        $this->assertSame('Ammar asked you to remind them: Call the bank', $mail->subject);
        $this->assertSame($share->url(), $mail->actionUrl);
    }

    public function test_share_by_whatsapp_opens_whatsapp_with_the_message(): void
    {
        $c = $this->contact();

        $response = $this->post("/tasks/{$this->task->id}/shares", ['contact_id' => $c->id, 'channel' => 'whatsapp']);

        $share = Share::firstOrFail();
        $response->assertRedirect($share->appLink());
        $this->assertStringStartsWith('https://wa.me/96891234567?text=', $share->appLink());

        $text = urldecode(parse_url($share->appLink(), PHP_URL_QUERY));
        $this->assertStringContainsString('Ammar asked you to remind them: "Call the bank"', $text);
        $this->assertStringContainsString('When: I open Claude', $text);
        $this->assertStringContainsString($share->url(), $text);
        Notification::assertNothingSent();
    }

    public function test_share_by_sms_opens_the_sms_app(): void
    {
        $c = $this->contact();

        $this->post("/tasks/{$this->task->id}/shares", ['contact_id' => $c->id, 'channel' => 'sms']);

        $this->assertStringStartsWith('sms:+96891234567?&body=', Share::firstOrFail()->appLink());
    }

    public function test_channel_must_fit_the_contact(): void
    {
        $emailOnly = $this->contact(['name' => 'Email only', 'phone' => null]);
        $phoneOnly = $this->contact(['name' => 'Phone only', 'email' => null]);

        $this->post("/tasks/{$this->task->id}/shares", ['contact_id' => $emailOnly->id, 'channel' => 'whatsapp'])
            ->assertSessionHasErrors('channel');
        $this->post("/tasks/{$this->task->id}/shares", ['contact_id' => $phoneOnly->id, 'channel' => 'email'])
            ->assertSessionHasErrors('channel');
        $this->assertDatabaseCount('shares', 0);
    }

    public function test_task_page_lists_shares(): void
    {
        $c = $this->contact();
        $this->post("/tasks/{$this->task->id}/shares", ['contact_id' => $c->id, 'channel' => 'whatsapp']);

        $this->get("/tasks/{$this->task->id}")->assertSee('Sara &middot; WhatsApp', false)->assertSee('not opened yet');
    }

    public function test_other_users_tasks_cannot_be_shared(): void
    {
        $other = User::factory()->create();
        $theirTask = $other->tasks()->create(['title' => 'Theirs', 'priority' => 'low']);
        $c = $this->contact();

        $this->post("/tasks/{$theirTask->id}/shares", ['contact_id' => $c->id, 'channel' => 'email'])->assertNotFound();
        $this->assertDatabaseCount('shares', 0);
    }

    // ----- The contact's page -----

    public function test_contact_sees_the_task_and_whether_it_is_done_without_login(): void
    {
        $c = $this->contact();
        $this->post("/tasks/{$this->task->id}/shares", ['contact_id' => $c->id, 'channel' => 'email']);
        $share = Share::firstOrFail();
        auth()->logout();

        $this->get('/shared/'.$share->token)->assertOk()
            ->assertSee('Call the bank')->assertSee('Not done yet')->assertSee('Please remind Ammar');
        $this->assertNotNull($share->fresh()->viewed_at);

        $this->task->update(['is_done' => true]);
        $this->get('/shared/'.$share->token)->assertSee('Done')->assertSee('No need to remind them');
    }

    public function test_contact_page_shows_no_private_details(): void
    {
        $this->task->update(['description' => 'My secret bank PIN note']);
        $c = $this->contact();
        $this->post("/tasks/{$this->task->id}/shares", ['contact_id' => $c->id, 'channel' => 'email']);
        auth()->logout();

        $this->get('/shared/'.Share::first()->token)
            ->assertDontSee('My secret bank PIN note')
            ->assertDontSee($this->user->email);
    }

    public function test_links_stop_working_when_stopped_trashed_or_unknown(): void
    {
        $c = $this->contact();
        $this->post("/tasks/{$this->task->id}/shares", ['contact_id' => $c->id, 'channel' => 'email']);
        $share = Share::firstOrFail();
        $token = $share->token;

        $this->get('/shared/does-not-exist')->assertNotFound();

        // Task in the trash: link stops.
        $this->delete("/tasks/{$this->task->id}");
        $this->get('/shared/'.$token)->assertNotFound();
        $this->patch("/trash/{$this->task->id}/restore");
        $this->get('/shared/'.$token)->assertOk();

        // Stop sharing: link stops.
        $this->delete("/tasks/{$this->task->id}/shares/{$share->id}");
        $this->get('/shared/'.$token)->assertNotFound();
    }
}
