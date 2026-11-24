<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LibraryCopy extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'book_id', 'accession_number', 'condition', 'status',
    ];

    public function book()
    {
        return $this->belongsTo(LibraryBook::class, 'book_id');
    }

    public function loans()
    {
        return $this->hasMany(LibraryLoan::class, 'copy_id');
    }
}
