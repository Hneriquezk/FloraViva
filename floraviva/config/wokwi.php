<?php
function wokwi_key(int $plantId): string
{
    $secret = getenv('DEVICE_API_KEY') ?: 'f79c08d65da545908bcb6485528f332fc6326efea6cc4faca1f59dcc7955baa2';
    return hash_hmac('sha256', 'floraviva-wokwi:' . $plantId, $secret);
}

function wokwi_demo_channel(int $plantId): string
{
    return hash_hmac('sha256', 'canal-publico-demo', wokwi_key($plantId));
}
