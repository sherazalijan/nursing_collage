<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentDocument extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'student_id',
        'document_type',
        'original_name',
        'file_path',
        'mime_type',
        'file_size',
        'uploaded_by',
        'verification_status',
        'verified_by',
        'verified_at',
        'verification_notes',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function uploader()
    {
        return $this->belongsTo(TenantUser::class, 'uploaded_by');
    }

    public function verifier()
    {
        return $this->belongsTo(TenantUser::class, 'verified_by');
    }
}
