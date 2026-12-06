<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchoolSetting extends Model
{
    /** @use HasFactory<\Database\Factories\SchoolSettingFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'motto',
        'address',
        'phone',
        'email',
        'logo_path',
        'principal_name',
    ];

    /**
     * Retrieve the single school settings record, creating a default if missing.
     */
    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'name' => config('app.name', 'Result Management System'),
        ]);
    }
}
