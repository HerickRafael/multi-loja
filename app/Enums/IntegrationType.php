<?php

namespace App\Enums;

enum IntegrationType: string
{
    case CATALOG  = 'catalog';
    case PRICE    = 'price';
    case STOCK    = 'stock';
    case SHIPPING = 'shipping';
}
