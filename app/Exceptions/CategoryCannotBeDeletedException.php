<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Contracts\Debug\ShouldntReport;

class CategoryCannotBeDeletedException extends Exception implements ShouldntReport
{
    //
}
