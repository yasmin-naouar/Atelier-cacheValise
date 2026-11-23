<?php

return [
    // false: a cash payment larger than the balance is refused.
    'allow_negative' => (bool) env('CASH_ALLOW_NEGATIVE', false),
];
