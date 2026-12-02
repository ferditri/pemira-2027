<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandingCandidate extends Model
{
    protected $fillable = [
        'section',
        'candidate_id',
        'person',
        'role_label',
        'name',
        'name_custom',
        'photo',
        'photo_custom',
        'vision',
        'mission',
        'sort_order',
    ];

    protected $casts = [
        'person' => 'integer',
        'name_custom' => 'boolean',
        'photo_custom' => 'boolean',
        'mission' => 'array',
        'sort_order' => 'integer',
    ];

    protected $with = ['candidate'];

    public function getNameAttribute($value)
    {
        if ($this->name_custom) {
            return $value;
        }

        if ($this->candidate) {
            $person = $this->person ? (int) $this->person : null;
            if ($person === 1) {
                return $this->candidate->name_1;
            }
            if ($person === 2) {
                return $this->candidate->name_2 ?: $this->candidate->name_1;
            }

            return $this->candidate->name_2
                ? "{$this->candidate->name_1} & {$this->candidate->name_2}"
                : $this->candidate->name_1;
        }

        return $value;
    }

    public function getPhotoAttribute($value)
    {
        if ($this->photo_custom) {
            return $value;
        }

        if ($this->candidate) {
            $person = $this->person ? (int) $this->person : null;
            if ($person === 2) {
                return $this->candidate->picture_2;
            }

            return $this->candidate->picture;
        }

        return $value;
    }

    public function getVisionAttribute($value)
    {
        if ($this->candidate) {
            return $this->candidate->vision;
        }
        return $value;
    }

    public function getMissionAttribute($value)
    {
        if ($this->candidate) {
            $lines = preg_split('/\r\n|\n|\r/', (string) $this->candidate->mission) ?: [];
            $cleaned = array_values(array_filter(array_map('trim', $lines), fn ($line) => $line !== ''));
            return $cleaned ?: [$this->candidate->mission];
        }
        return $this->castAttribute('mission', $value);
    }

    public function candidate()
    {
        return $this->belongsTo(Candidate::class);
    }
}
