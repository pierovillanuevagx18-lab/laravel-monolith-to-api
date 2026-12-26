<?php

return [
    // The switch of the migration. Turning it off is the rollback plan.
    'use_new_code' => (bool) env('ORDERS_USE_NEW_CODE', false),
];
