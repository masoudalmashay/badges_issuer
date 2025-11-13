<?php

namespace App\Enums;

enum Religion: string
{
    case None = 'none';
    case Christianity = 'christianity';
    case Islam = 'islam';
    case Hinduism = 'hinduism';
    case Buddhism = 'buddhism';
    case Sikhism = 'sikhism';
    case Judaism = 'judaism';
}
