<?php

namespace App\Models;

use App\Models\Concerns\HasSortOrder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'body', 'tech', 'cta_label', 'cta_href', 'sort_order'])]
class Service extends Model
{
    use HasSortOrder;
}
