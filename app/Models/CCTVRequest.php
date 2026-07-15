<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CCTVRequest extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tCCTVreqForm';
    protected $fillable =
    [
        'cctvreqID',
        'requestorName',
        'requestDate',
        'requestorAddress',
        'email',
        'contactnumber',
        'IDName',
        'IDNumber',
        'incidentDate',
        'incidentLocation',
        'requestType',
        'attachmentType',
        'preparedBy',
        'notedBy',
        'approvedBy',
    ];

    public $timestamps = false;
}
