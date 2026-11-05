<?php

namespace App\Models;

use App\Models\Concerns\HasSortOrder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'detail', 'sort_order'])]
class TimelineEntry extends Model
{
    use HasSortOrder;
}
