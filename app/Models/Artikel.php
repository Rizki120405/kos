<?php

namespace App\Models;

use HTMLPurifier;
use HTMLPurifier_Config;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Artikel extends Model
{
    use HasFactory;

    protected $table = 'artikels';

    protected static function boot()
    {
        parent::boot();
        static::deleting(function($image){
            if($image->image && Storage::disk('public')->exists($image->image)){
                Storage::disk('public')->delete($image->image);
            }
        });
    }

    protected $fillable = [
        'title',
        'slug',
        'image',
        'deskripsi',
        'view',
    ];

    protected $appends = [
        'reading_time',
        'word_count',
        'short_deskripsi',
        'formatted_date',
        'image_url',
        'parsed_deskripsi',
    ];

    /**
     * Sanitize HTML content to prevent XSS while allowing rich text formatting.
     */
    public static function sanitizeHtml(?string $html): string
    {
        if (empty($html)) {
            return '';
        }

        // Keep plain text safe and preserve its line breaks before purification.
        if (strip_tags($html) === $html) {
            $html = nl2br(e($html));
        }

        static $purifier = null;

        if ($purifier === null) {
            $config = HTMLPurifier_Config::createDefault();
            $config->set(
                'HTML.Allowed',
                'p,br,strong,b,em,i,u,s,ul,ol,li,h1,h2,h3,h4,blockquote,hr,table,thead,tbody,tfoot,tr,th[colspan|rowspan],td[colspan|rowspan],a[href|title]'
            );
            $config->set('URI.AllowedSchemes', [
                'http' => true,
                'https' => true,
                'mailto' => true,
            ]);

            $purifier = new HTMLPurifier($config);
        }

        return trim($purifier->purify($html));
    }

    public function getParsedDeskripsiAttribute(): string
    {
        return self::sanitizeHtml($this->deskripsi);
    }

    public function getReadingTimeAttribute(): string
    {
        $words = str_word_count(strip_tags($this->deskripsi ?? ''));
        $minutes = max(1, ceil($words / 180));
        return "{$minutes} mnt baca";
    }

    public function getWordCountAttribute(): int
    {
        return str_word_count(strip_tags($this->deskripsi ?? ''));
    }

    public function getShortDeskripsiAttribute(): string
    {
        return \Illuminate\Support\Str::limit(strip_tags($this->deskripsi ?? ''), 120);
    }

    public function getFormattedDateAttribute(): string
    {
        return $this->created_at ? $this->created_at->isoFormat('D MMM Y') : '-';
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? asset('storage/' . $this->image) : null;
    }
}
