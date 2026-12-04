<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A step a driver tapped on the website, waiting for the desktop POS to pick it up.
 *
 * @property int $id
 * @property string $order_ref
 * @property string $status
 * @property int|null $user_id
 * @property Carbon|null $created_at
 */
#[Fillable(['order_ref', 'status', 'user_id'])]
class DeliveryDriverUpdate extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
