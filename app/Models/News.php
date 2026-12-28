<?php

namespace App\Models;

use App\Support\ArticleSanitizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class News extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'content',
        'user_id',
        'image',
        'is_active',
        'views',
        'published_date',
    ];

    public function users(){
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /** Article HTML that is safe to print with {!! !!}. */
    public function safeContent(): string
    {
        // Articles written before the text editor are plain text with line breaks.
        return $this->content === strip_tags($this->content)
            ? nl2br(e($this->content))
            : ArticleSanitizer::clean($this->content);
    }

    /** Short plain-text preview, to print with {{ }}. */
    public function excerpt(int $limit): string
    {
        $text = strip_tags(preg_replace('/<(br|\/p)\b[^>]*>/i', ' ', $this->safeContent()));

        return Str::limit(Str::squish(html_entity_decode($text, ENT_QUOTES | ENT_HTML5)), $limit);
    }

}
