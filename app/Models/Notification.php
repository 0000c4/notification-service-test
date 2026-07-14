<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $channel
 * @property string $message
 * @property string $status
 * @property string|null $error_message
 * @property int $attempts
 * @property string|null $last_attempt_at
 * @property string $created_at
 * @property string $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static> where(...$args)
 * @method static \Illuminate\Database\Eloquent\Builder<static> whereDate(...$args)
 * @method static \Illuminate\Database\Eloquent\Builder<static> whereIn(...$args)
 * @method static Notification create(array $attributes)
 * @method static Notification findOrFail(int $id)
 * @method static \Illuminate\Pagination\LengthAwarePaginator<static> paginate(...$args)
 */
class Notification extends Model
{
    protected $fillable = [
        'user_id',
        'channel',
        'message',
        'status',
        'error_message',
        'attempts',
        'last_attempt_at',
    ];

    protected function casts(): array
    {
        return [
            'last_attempt_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
