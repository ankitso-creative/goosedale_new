<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GalleryImage extends Model
{
    use HasFactory;

    protected $table = 'tbl_media_images';

    public $timestamps = false;

    protected $fillable = ['title', 'attachment', 'created_on', 'updated_on'];
}
