<?php

namespace App\Helpers;

use GuzzleHttp\Client;

class ClientFactory
{
    public static function make($baseUri)
    {
        return new Client([
            'base_uri' => $baseUri,
            'timeout' => 30,
            'headers' => [
                'Content-Type' => 'text/plain'
            ]
        ]);
    }
}