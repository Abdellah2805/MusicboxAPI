<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Album extends Model
{
    use HasFactory;

    protected $fillable = [
        'titre',
        'annee',
        'artiste_id',
    ];

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class, 'artiste_id');
    }

    public function songs(): HasMany
    {
        return $this->hasMany(Song::class, 'album_id');
    }
}
