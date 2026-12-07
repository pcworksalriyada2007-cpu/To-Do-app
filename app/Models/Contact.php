<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A person who can remind the user (no account needed). */
class Contact extends Model
{
    /** Country code added to local numbers (8 digits in Oman). */
    public const DEFAULT_COUNTRY_CODE = '968';

    protected $fillable = ['name', 'email', 'phone'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shares(): HasMany
    {
        return $this->hasMany(Share::class);
    }

    /** "+968 9123-4567" -> "96891234567", "91234567" -> "96891234567", "0096891234567" -> "96891234567" */
    public static function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (strlen($digits) === 8) {
            $digits = self::DEFAULT_COUNTRY_CODE.$digits;
        }

        return $digits;
    }

    /** Ways this contact can be reached. */
    public function channels(): array
    {
        $channels = [];
        if ($this->phone) {
            $channels[] = Share::WHATSAPP;
        }
        if ($this->email) {
            $channels[] = Share::EMAIL;
        }
        if ($this->phone) {
            $channels[] = Share::SMS;
        }

        return $channels;
    }

    public function phoneForHumans(): ?string
    {
        return $this->phone ? '+'.$this->phone : null;
    }
}
