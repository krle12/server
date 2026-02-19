<?php

namespace App\Core\Enum;

enum NATSMessageBodyType: string
{
    case EVENT = 'event';
    case NOTIFICATION = 'notification';
    case NOTIFY = 'notify';
}