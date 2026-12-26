<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class ImagePost extends Model
{
    use HasFactory;


    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'tags_post', 'image_id', 'tag_id');
    }


    public function favoritedBy()
    {
        return $this->belongsToMany(User::class, 'favorites_posts', 'image_id', 'user_id')->withTimestamps();
    }

    public function isFavoritedByUser()
    {
        return $this->favoritedBy->contains(Auth::user()->id);
    }

    public function refreshDanbooruTags(): bool
    {
        if (!preg_match(
            '~^https://danbooru\.donmai\.us/posts/(\d+)(?:[?#].*)?$~',
            $this->danbooru_url ?? '',
            $matches
        )) {
            return false;
        }

        $url = 'https://danbooru.donmai.us/posts/' . $matches[1];

        $response = Http::timeout(15)->get($url . '.json');

        if (!$response->successful()) {
            return false;
        }

        $datos = $response->json();

        if (!isset($datos['tag_string'])) {
            return false;
        }

        if (!empty($datos['tag_string_general'])) {
            Tag::newTagGeneral($datos['tag_string_general']);
        }

        if (!empty($datos['tag_string_character'])) {
            Tag::newTagCharacters($datos['tag_string_character']);
        }

        if (!empty($datos['tag_string_copyright'])) {
            Tag::newTagCopyright($datos['tag_string_copyright']);
        }

        $this->danbooru_url = $url;
        $this->secondary_tags = $datos['tag_string'];

        if (!$this->original_url) {
            $this->original_url = $datos['source'] ?? null;
        }

        return $this->save();
    }

    public function scopeWithSecondaryTag($query, string $name)
    {
        $name = str_replace(' ', '_', trim($name));

        return $query->whereRaw(
            "LOCATE(?, CONCAT(' ', secondary_tags, ' ')) > 0",
            [' ' . $name . ' ']
        );
    }
}
