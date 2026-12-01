<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Requisition extends Model
{
    use HasFactory;

    public const FILE_FIELDS = ['file1', 'file2', 'file3', 'file4', 'file5'];
}
