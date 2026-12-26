<?php

/** Format an amount with the store currency: money(4500) => "ETB 4,500.00" */
function money($amount): string
{
    return config('app.currency').' '.number_format((float) $amount, 2);
}
