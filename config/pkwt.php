<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Company signatory
    |--------------------------------------------------------------------------
    |
    | The person who signs PKWT contracts on behalf of the company. These
    | appear in the opening party block and the signature table of every
    | generated contract.
    |
    */

    'signatory_name' => env('PKWT_SIGNATORY_NAME', 'Rachel Luwih Budi'),

    'signatory_position' => env('PKWT_SIGNATORY_POSITION', 'Head of Human Capital and General Affairs'),

    /*
    |--------------------------------------------------------------------------
    | Company details
    |--------------------------------------------------------------------------
    |
    | Rendered into the contract preamble. Kept here rather than hardcoded in
    | the template so a legal entity change is a config change.
    |
    */

    'company_name' => env('PKWT_COMPANY_NAME', 'PT Medquest Jaya Global'),

];
