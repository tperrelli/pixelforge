<?php

namespace App\Models;

use App\Domain\Enums\GenerationStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Generation extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'external_id',
        'prompt',
        'size',
        'quality',
        'reference_images',
        'status',
        'estimated_cost_nano',
        'actual_cost_nano',
        'provider_cost_nano',
        'image_url',
        'image_url_expires_at',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'status' => GenerationStatus::class,
            'reference_images' => 'array',
            'estimated_cost_nano' => 'integer',
            'actual_cost_nano' => 'integer',
            'provider_cost_nano' => 'integer',
            'image_url_expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
