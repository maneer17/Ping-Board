<?php

namespace App\Enums;

enum AlertChannelType: string
{
    case Webhook = 'webhook';
    case Email = 'email';
}
