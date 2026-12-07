<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\HelpChain;
use App\Models\Share;
use App\Models\Task;
use App\Models\User;
use App\Notifications\HelpChainUpdate;
use App\Notifications\ShareRequest;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class HelpChainTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Task $task;
    private Contact $sara;   // email + phone
    private Contact $ali;    // email + phone

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-07 10:00:00');
        Notification::fake();
        config(['services.twilio' => ['sid' => null, 'token' => null, 'sms_from' => null, 'whatsapp_from' => null]]);

        $this->user = User::factory()->create(['name' => 'Ammar']);
        $this->actingAs($this->user);
        $this->task = $this->user->tasks()->create(['title' => 'Call the bank', 'priority' => 'low']);
        $this->sara = $this->user->contacts()->create(['name' => 'Sara', 'email' => 'sara@example.com', 'phone' => '96899000001']);
        $this->ali = $this->user->contacts()->create(['name' => 'Ali', 'email' => 'ali@example.com', 'phone' => '96899000002']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function start(array $people, array $ways, int $wait = 10)
    {
        return $this->post("/tasks/{$this->task->id}/help", [
            'people' => $people, 'ways' => $ways, 'wait_minutes' => $wait,
        ]);
    }

    private function tick(string $time): void
    {
        Carbon::setTestNow($time);
        $this->artisan('help:advance')->assertSuccessful();
    }

    private function emailsTo(string $address): int
    {
        return Notification::sent(new AnonymousNotifiable, ShareRequest::class)
            ->filter(fn ($n) => $n->share->contact->email === $address)->count();
    }

    private function enableTwilio(?array $response = null, int $status = 201): void
    {
        config(['services.twilio' => ['sid' => 'AC123', 'token' => 'secret', 'sms_from' => '+15550001111', 'whatsapp_from' => '+14155238886']]);
        Http::fake(['api.twilio.com/*' => Http::response($response ?? ['sid' => 'SM'.uniqid()], $status)]);
    }

    public function test_without_twilio_whatsapp_and_sms_are_skipped_and_email_goes_at_once(): void
    {
        $this->start([$this->sara->id], ['whatsapp', 'email', 'sms'])
            ->assertSessionHas('status', 'Help started: asked Sara by Email.');

        $chain = HelpChain::firstOrFail();
        $this->assertSame(['skipped', 'sent', 'pending'], $chain->steps->pluck('status')->all());
        $this->assertSame('not set up yet', $chain->steps[0]->note);
        $this->assertSame(1, $this->emailsTo('sara@example.com'));
        $this->assertSame('2026-12-07 10:10:00', $chain->next_at->toDateTimeString());
    }

    public function test_no_answer_in_time_moves_to_the_next_person(): void
    {
        $this->start([$this->sara->id, $this->ali->id], ['email']);

        $this->tick('2026-12-07 10:09:00');
        $this->assertSame(0, $this->emailsTo('ali@example.com')); // not yet

        $this->tick('2026-12-07 10:10:00');
        $this->assertSame(1, $this->emailsTo('ali@example.com'));
        $this->assertSame('running', HelpChain::first()->status);
    }

    public function test_nobody_answers_the_user_is_told(): void
    {
        $this->start([$this->sara->id, $this->ali->id], ['email']);
        $this->tick('2026-12-07 10:10:00'); // Ali asked
        $this->tick('2026-12-07 10:20:00'); // nobody left

        $chain = HelpChain::first();
        $this->assertSame(HelpChain::NO_ANSWER, $chain->status);
        Notification::assertSentTo($this->user, HelpChainUpdate::class, fn ($n) => str_contains($n->text, 'Nobody answered'));
    }

    public function test_answer_button_stops_the_chain_and_tells_the_user(): void
    {
        $this->start([$this->sara->id, $this->ali->id], ['email']);
        $share = Share::firstOrFail();
        auth()->logout(); // Sara has no account

        $this->get('/shared/'.$share->token)->assertSee("OK, I'll remind Ammar", false);
        $this->post("/shared/{$share->token}/answer")->assertRedirect('/shared/'.$share->token);

        $this->assertSame(HelpChain::ANSWERED, HelpChain::first()->status);
        $this->assertNotNull($share->fresh()->answered_at);
        Notification::assertSentTo($this->user, HelpChainUpdate::class, fn ($n) => $n->text === 'Sara will remind you about "Call the bank".');
        $this->get('/shared/'.$share->token)->assertSee('You said you will remind them');

        // Ali is never asked.
        $this->tick('2026-12-07 10:30:00');
        $this->assertSame(0, $this->emailsTo('ali@example.com'));
    }

    public function test_answering_twice_tells_the_user_once(): void
    {
        $this->start([$this->sara->id], ['email']);
        $share = Share::firstOrFail();

        $this->post("/shared/{$share->token}/answer");
        $this->post("/shared/{$share->token}/answer");

        Notification::assertSentToTimes($this->user, HelpChainUpdate::class, 1);
    }

    public function test_task_done_stops_the_chain(): void
    {
        $this->start([$this->sara->id, $this->ali->id], ['email']);
        $this->patch("/tasks/{$this->task->id}/toggle");

        $this->tick('2026-12-07 10:10:00');

        $this->assertSame(HelpChain::DONE, HelpChain::first()->status);
        $this->assertSame(0, $this->emailsTo('ali@example.com'));
    }

    public function test_task_in_trash_stops_the_chain(): void
    {
        $this->start([$this->sara->id, $this->ali->id], ['email']);
        $this->delete("/tasks/{$this->task->id}");

        $this->tick('2026-12-07 10:10:00');

        $this->assertSame(HelpChain::DONE, HelpChain::first()->status);
    }

    public function test_user_can_stop_it(): void
    {
        $this->start([$this->sara->id, $this->ali->id], ['email']);
        $chain = HelpChain::firstOrFail();

        $this->post("/tasks/{$this->task->id}/help/{$chain->id}/stop");
        $this->tick('2026-12-07 10:10:00');

        $this->assertSame(HelpChain::STOPPED, $chain->fresh()->status);
        $this->assertSame(0, $this->emailsTo('ali@example.com'));
    }

    public function test_way_order_then_person_order_with_twilio(): void
    {
        $this->enableTwilio();
        $this->start([$this->sara->id, $this->ali->id], ['whatsapp', 'sms']);

        $chain = HelpChain::firstOrFail();
        $this->assertSame(
            ['Sara whatsapp', 'Sara sms', 'Ali whatsapp', 'Ali sms'],
            $chain->steps->map(fn ($s) => $s->contact->name.' '.$s->channel)->all(),
        );

        // First: WhatsApp to Sara right away.
        Http::assertSent(fn ($req) => $req['To'] === 'whatsapp:+96899000001'
            && $req['From'] === 'whatsapp:+14155238886'
            && str_contains($req['Body'], 'Ammar asked you to remind them: "Call the bank"'));

        // 10 minutes later: SMS to Sara.
        $this->tick('2026-12-07 10:10:00');
        Http::assertSent(fn ($req) => $req['To'] === '+96899000001' && $req['From'] === '+15550001111');

        // Then WhatsApp to Ali.
        $this->tick('2026-12-07 10:20:00');
        Http::assertSent(fn ($req) => $req['To'] === 'whatsapp:+96899000002');
        Http::assertSentCount(3);
    }

    public function test_twilio_error_skips_to_the_next_way(): void
    {
        $this->enableTwilio(['message' => 'Invalid number'], 400);

        $this->start([$this->sara->id], ['sms', 'email']);

        $steps = HelpChain::firstOrFail()->steps;
        $this->assertSame('skipped', $steps[0]->status);
        $this->assertStringContainsString('Invalid number', $steps[0]->note);
        $this->assertSame('sent', $steps[1]->status);
        $this->assertSame(1, $this->emailsTo('sara@example.com'));
        $this->assertSame(1, Share::count()); // the failed SMS left no share behind
    }

    public function test_ways_a_person_cannot_use_are_left_out(): void
    {
        $emailOnly = $this->user->contacts()->create(['name' => 'Mona', 'email' => 'mona@example.com']);

        $this->start([$emailOnly->id], ['whatsapp', 'email', 'sms']);

        $this->assertSame(['email'], HelpChain::firstOrFail()->steps->pluck('channel')->all());
    }

    public function test_nothing_can_be_sent_ends_at_once(): void
    {
        $phoneOnly = $this->user->contacts()->create(['name' => 'Omar', 'phone' => '96899000009']);

        $this->start([$phoneOnly->id], ['whatsapp'])
            ->assertSessionHas('status', 'Help could not start: none of the chosen ways is set up yet (only Email works without Twilio).');

        $this->assertSame(HelpChain::NO_ANSWER, HelpChain::first()->status);
    }

    public function test_validation(): void
    {
        $this->start([], ['email'])->assertSessionHasErrors('people');
        $this->start([$this->sara->id], [])->assertSessionHasErrors('ways');
        $this->start([$this->sara->id], ['pigeon'])->assertSessionHasErrors('ways.0');
        $this->start([$this->sara->id], ['email'], 0)->assertSessionHasErrors('wait_minutes');

        $other = User::factory()->create();
        $theirs = $other->contacts()->create(['name' => 'X', 'email' => 'x@example.com']);
        $this->start([$theirs->id], ['email'])->assertSessionHasErrors('people');

        $this->assertDatabaseCount('help_chains', 0);
    }

    public function test_only_one_running_chain_per_task(): void
    {
        $this->start([$this->sara->id], ['email']);
        $this->start([$this->ali->id], ['email'])->assertSessionHasErrors('people');

        $this->assertDatabaseCount('help_chains', 1);
    }

    public function test_task_page_shows_the_chain(): void
    {
        $this->start([$this->sara->id, $this->ali->id], ['whatsapp', 'email']);

        $this->get("/tasks/{$this->task->id}")->assertOk()
            ->assertSee('Running')
            ->assertSee('skipped (not set up yet)')
            ->assertSee('sent 10:00');
    }

    public function test_other_users_cannot_start_or_stop_help(): void
    {
        $other = User::factory()->create();
        $theirTask = $other->tasks()->create(['title' => 'Theirs', 'priority' => 'low']);
        $this->post("/tasks/{$theirTask->id}/help", ['people' => [$this->sara->id], 'ways' => ['email'], 'wait_minutes' => 10])
            ->assertNotFound();

        $this->start([$this->sara->id], ['email']);
        $chain = HelpChain::first();
        $this->actingAs($other);
        $this->post("/tasks/{$this->task->id}/help/{$chain->id}/stop")->assertNotFound();
        $this->assertTrue($chain->fresh()->isRunning());
    }

    public function test_answer_on_a_manual_share_also_tells_the_user(): void
    {
        $this->post("/tasks/{$this->task->id}/shares", ['contact_id' => $this->sara->id, 'channel' => 'email']);
        $share = Share::firstOrFail();

        $this->post("/shared/{$share->token}/answer");

        Notification::assertSentTo($this->user, HelpChainUpdate::class, fn ($n) => str_starts_with($n->text, 'Sara will remind you'));
    }

    public function test_advance_is_scheduled_every_minute(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains($e->command ?? '', 'help:advance'));

        $this->assertNotNull($event);
        $this->assertSame('* * * * *', $event->expression);
    }
}
