<?php

namespace App\Core\Enum;

enum NATSMessageBodyAction: string
{
    case CREATED = 'created';
    case UPDATED = 'updated';
    case DELETED = 'deleted';
}