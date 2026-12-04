<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $token_hash
 * @property Carbon|null $last_used_at
 * @property-read User $user
 */
#[Fillable(['user_id', 'token_hash', 'last_used_at'])]
class DeliveryApiToken extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Tokens are stored as SHA-256 hashes, so a database leak does not expose usable tokens.
     */
    public static function hash(string $plainTextToken): string
    {
        return hash('sha256', $plainTextToken);
    }
}
