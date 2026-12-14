<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['video_id', 'title', 'artist', 'file_path', 'mime_type', 'size_bytes'])]
class UploadedTrack extends Model
{
    use BelongsToUser;
}
