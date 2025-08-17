<?php
return [
    'verify' => true,
    'cafile' => env('SSL_CA_FILE', 'C:\laragon\etc\ssl\cacert.pem'),
    'verify_peer' => true,
    'verify_peer_name' => true,
];