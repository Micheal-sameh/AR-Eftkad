<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // Page shown on /about-church (embedded, opened and shared). Its host must be
    // allowed in frame-src of the CSP in docker/nginx/default.conf.
    'about_church' => [
        'url' => env('ABOUT_CHURCH_URL', env('CHURCH_WEEK_URL', 'https://www.avarewase.org/eftekadnews/')),
    ],

    // Page shown on /service-helper (the Eftekad guide on the church website). Must be https: browsers refuse an http site inside the
    // https app (mixed content). Its host must be allowed in frame-src too.
    'service_helper' => [
        'url' => env('SERVICE_HELPER_URL', 'https://www.avarewase.org/eftekadguide'),
    ],

];
