<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Romanlazko\Telegram\Models\TelegramBot as Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class TelegramBot extends Model implements HasMedia
{
    use InteractsWithMedia;

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('bots')
            ->singleFile()
            ->registerMediaConversions(function (Media $media) {
                $this
                    ->addMediaConversion('thumb')
                    ->keepOriginalImageFormat()
                    ->width(100)
                    ->height(100);
            });
    }

    public function chats(): HasMany
    {
        return $this->hasMany(TelegramChat::class);
    }
    
    public static function webhookSecret(int|string $id): string
    {
        return hash_hmac('sha256', "telegram-webhook-{$id}", config('app.key'));
    }

    public static function webhookData(int|string $id): array
    {
        return [
            'url' => config('app.url')."/api/telegram/{$id}",
            'secret_token' => self::webhookSecret($id),
        ];
    }

    //SCOPES

    public function scopeIsActive($query)
    {
        return $query->where('is_active', true);
    }
}
