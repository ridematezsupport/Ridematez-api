<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    protected $table = 'india_locations_table';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'id',
        'name',
        'state_name',
        'district_name',
        'location_type',
        'latitude',
        'longitude',
        'osm_id',
        'osm_type',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'osm_id' => 'integer',
        ];
    }
}
