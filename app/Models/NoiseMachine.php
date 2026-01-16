<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NoiseMachine extends Model
{
    protected $table = 'noise_machine';

    protected $fillable = ['sound_id', 'is_playing', 'volume'];

    protected $casts = [
        'is_playing' => 'boolean',
        'volume' => 'integer',
    ];

    /**
     * Get the singleton instance of NoiseMachine.
     * Creates one if it doesn't exist.
     */
    public static function instance(): self
    {
        $instance = self::first();

        if (!$instance) {
            $instance = self::create([
                'sound_id' => null,
                'is_playing' => false,
                'volume' => 50,
            ]);
        }

        return $instance;
    }

    /**
     * Get the current sound.
     */
    public function sound(): BelongsTo
    {
        return $this->belongsTo(Sound::class);
    }

    /**
     * Get the next sound in the library.
     */
    public function nextSound(): ?Sound
    {
        if (!$this->sound_id) {
            return Sound::orderBy('id')->first();
        }

        return Sound::where('id', '>', $this->sound_id)
            ->orderBy('id')
            ->first() ?? Sound::orderBy('id')->first();
    }

    /**
     * Get the previous sound in the library.
     */
    public function previousSound(): ?Sound
    {
        if (!$this->sound_id) {
            return Sound::orderBy('id', 'desc')->first();
        }

        return Sound::where('id', '<', $this->sound_id)
            ->orderBy('id', 'desc')
            ->first() ?? Sound::orderBy('id', 'desc')->first();
    }
}
