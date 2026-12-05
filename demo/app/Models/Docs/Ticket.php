<?php

namespace App\Models\Docs;

use App\Models\Task;

class Ticket extends Task
{
    use InBucket;
}
