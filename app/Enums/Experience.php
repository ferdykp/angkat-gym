<?php

namespace App\Enums;

enum Experience: string
{
    use HasLabel;

    case Beginner = 'beginner';
    case Intermediate = 'intermediate';
    case Advanced = 'advanced';
}
