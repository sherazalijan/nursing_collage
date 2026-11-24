<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LibraryBook extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'isbn', 'title', 'author', 'publisher', 'category',
        'shelf_location', 'description', 'status', 'created_by',
    ];

    public function copies()
    {
        return $this->hasMany(LibraryCopy::class, 'book_id');
    }
}
