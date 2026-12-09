<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CannedReply extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'shortcut', 'body_ar', 'body_en', 'category', 'usage_count', 'created_by'];

    public function body(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale === 'en' && $this->body_en ? $this->body_en : $this->body_ar;
    }
}
