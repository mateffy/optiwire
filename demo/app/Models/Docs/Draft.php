<?php

namespace App\Models\Docs;

use App\Models\Task;

class Draft extends Task
{
    use InBucket;
}
