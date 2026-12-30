<?php

namespace Plugins\LiveChat\Models;

use Illuminate\Database\Eloquent\Model;

class LiveChatSavedReply extends Model
{
    protected $fillable = [
        'title',
        'body',
        'sort_order',
    ];
}
