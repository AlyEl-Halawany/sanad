<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $title
 * @property string $shortcut
 * @property string $body_ar
 * @property string|null $body_en
 * @property string|null $category
 * @property int $usage_count
 * @property int|null $created_by
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
class CannedReply extends Model
{
    protected $fillable = ['title', 'shortcut', 'body_ar', 'body_en', 'category', 'usage_count', 'created_by'];

    public function body(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale === 'en' && $this->body_en ? $this->body_en : $this->body_ar;
    }
}
