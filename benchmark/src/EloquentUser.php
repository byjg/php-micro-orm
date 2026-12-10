<?php

namespace Bench;

use Illuminate\Database\Eloquent\Model;

class EloquentUser extends Model
{
    protected $table = 'bench_user';
    public $timestamps = false;
    protected $fillable = ['name', 'email', 'age'];
}
