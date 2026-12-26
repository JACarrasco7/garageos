<?php

namespace App\Modules\Trips\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Lo que un usuario marca en una ruta: que la guarda para otro día o que la ha hecho y la recomienda.
 */
class TripRouteMark extends Model
{
    public const SAVED = 'saved';

    public const RECOMMENDED = 'recommended';

    protected $fillable = ['trip_route_id', 'user_id', 'kind'];
}
