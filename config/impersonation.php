<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Impersonation Token Lifetime
    |--------------------------------------------------------------------------
    |
    | The number of minutes that a temporary impersonation token remains valid.
    | By default, it is set to 15 minutes.
    |
    */
    'token_lifetime_minutes' => 15,

    /*
    |--------------------------------------------------------------------------
    | Read Only Financial Transactions
    |--------------------------------------------------------------------------
    |
    | When enabled (true), Super Admins will not be allowed to perform financial
    | mutations (POST, PUT, PATCH, DELETE) while impersonating a company.
    |
    */
    'read_only_financials' => true,
];
