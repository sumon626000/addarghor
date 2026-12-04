<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class MusicPlaylist extends Model
{
    protected $fillable = ['user_id', 'name', 'published'];

    public function tracks(): BelongsToMany
    {
        return $this->belongsToMany(MusicTrack::class, 'music_playlist_tracks', 'playlist_id', 'track_id')->orderByPivot('position');
    }

    public function replaceTracks(array $ids): void
    {
        $this->tracks()->sync(collect($ids)->values()->mapWithKeys(fn ($id, $position) => [$id => ['position' => $position]])->all());
    }
}
