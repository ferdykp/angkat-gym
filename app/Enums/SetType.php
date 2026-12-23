<?php

namespace App\Enums;

enum SetType: string
{
    use HasLabel;

    case Normal = 'normal';
    case Warmup = 'warmup';
    case Drop = 'drop';
    case Failure = 'failure';
}
