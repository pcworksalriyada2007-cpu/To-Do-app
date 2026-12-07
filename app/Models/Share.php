<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** A task sent to a contact, so that the contact reminds the user. */
class Share extends Model
{
    public const WHATSAPP = 'whatsapp';
    public const EMAIL = 'email';
    public const SMS = 'sms';

    public const CHANNELS = [
        self::WHATSAPP => 'WhatsApp',
        self::EMAIL => 'Email',
        self::SMS => 'SMS',
    ];

    protected $fillable = ['contact_id', 'channel', 'token', 'sent_at'];

    protected $hidden = ['token'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'viewed_at' => 'datetime', 'answered_at' => 'datetime'];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public static function newToken(): string
    {
        return Str::random(40);
    }

    public function channelName(): string
    {
        return self::CHANNELS[$this->channel] ?? $this->channel;
    }

    /** The page the contact opens (no login). */
    public function url(): string
    {
        return route('shared.show', $this->token);
    }

    /** The text the contact gets. */
    public function messageText(): string
    {
        $task = $this->task;
        $owner = $task->user->name;

        $lines = ["Hi {$this->contact->name}, {$owner} asked you to remind them: \"{$task->title}\"."];

        if ($task->isHaveToDo() && $task->verb && ! $task->verbIsThisApp()) {
            $lines[] = "When: {$task->verb}.";
        }
        if ($task->due_date) {
            $lines[] = 'Due: '.$task->due_date->format('D M j, Y').'.';
        }
        $lines[] = "See it, and whether it's done: ".$this->url();

        return implode("\n", $lines);
    }

    /** Link that opens WhatsApp or the SMS app with the message ready. */
    public function appLink(): ?string
    {
        $text = rawurlencode($this->messageText());

        return match ($this->channel) {
            self::WHATSAPP => 'https://wa.me/'.$this->contact->phone.'?text='.$text,
            self::SMS => 'sms:+'.$this->contact->phone.'?&body='.$text,
            default => null,
        };
    }
}
