<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Post extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * fillable
     *
     * @var array
     */
    protected $fillable = [
        'user_id',
        'title',
        'content',
        'slug',
        'publushed_at',
        'count_view',
    ];

    /**
     * hidden
     *
     * @var array
     */
    protected $hidden = [];

    /**
     * casts
     *
     * @var array
     */
    protected $casts = [
        'publushed_at' => 'datetime',
        'count_view' => 'integer',
    ];

    /**
     * user
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
