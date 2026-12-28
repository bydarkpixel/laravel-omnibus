<?php

use DarkPixel\Omnibus\PriorPriceRule;

return [

    /*
     * How to find the prior price when a product is reduced more than once.
     * The README shows which rule fits which country.
     */
    'rule' => PriorPriceRule::EveryReduction,

    /*
     * The law asks for at least 30 days. You may take a longer period. A shorter one is ignored.
     */
    'days' => 30,

    /*
     * The time zone of your customers. It decides when a day starts.
     */
    'timezone' => 'Europe/Bratislava',

    /*
     * Currencies whose smallest unit is not a hundredth: number of decimals.
     * Add yours before you save the first price in it.
     */
    'decimals' => [
        'ISK' => 0,
    ],

];
