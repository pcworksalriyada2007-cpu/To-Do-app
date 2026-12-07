<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HelpChainStep extends Model
{
    public const PENDING = 'pending';
    public const SENT = 'sent';
    public const SKIPPED = 'skipped';

    protected $fillable = ['position', 'contact_id', 'channel', 'status', 'note', 'share_id', 'done_at'];

    protected function casts(): array
    {
        return ['done_at' => 'datetime'];
    }

    public function chain(): BelongsTo
    {
        return $this->belongsTo(HelpChain::class, 'help_chain_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function share(): BelongsTo
    {
        return $this->belongsTo(Share::class);
    }

    public function channelName(): string
    {
        return Share::CHANNELS[$this->channel] ?? $this->channel;
    }
}
