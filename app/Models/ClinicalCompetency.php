<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ClinicalCompetency extends Model
{
    protected $connection = 'tenant';
    protected $fillable = ['code','name','category','description','status'];
}
