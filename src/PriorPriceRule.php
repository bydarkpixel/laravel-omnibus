<?php

namespace DarkPixel\Omnibus;

enum PriorPriceRule: string
{
    /** The lowest price in the 30 days before the latest reduction. */
    case EveryReduction = 'every_reduction';

    /** The lowest price in the 30 days before the first of several reductions in a row. */
    case FirstReduction = 'first_reduction';

    /** The price right before the first reduction, for goods that expire soon. */
    case LastPriceBeforeFirstReduction = 'last_price_before_first_reduction';
}
