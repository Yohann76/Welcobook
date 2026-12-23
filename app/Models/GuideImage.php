<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $welcome_guide_id
 * @property string $encoded_image
 */
#[Hidden(['encoded_image'])]
class GuideImage extends Model
{
    public $timestamps = false;
}
