<?php

/*
|--------------------------------------------------------------------------
| Proxies de confianza
|--------------------------------------------------------------------------
|
| El middleware TrustProxies de Laravel lee esta clave. Solo se confía en la red interna de
| Docker, donde vive Nginx: Compose inyecta TRUSTED_PROXIES con la subred de la red del proyecto
| (DOCKER_SUBNET en el .env de la raíz). Vacía o sin definir: no se confía en nadie y la IP es
| siempre la de quien se conecta (REMOTE_ADDR).
|
| Nginx habla con PHP-FPM por FastCGI y ya entrega la IP del dispositivo en REMOTE_ADDR. Además
| reescribe X-Forwarded-For con esa misma IP (docker/nginx/default.conf), así que un dispositivo no
| puede inventar su IP aunque llegue a través de la red de Docker. Solo se confía en X-Forwarded-For
| y X-Forwarded-Proto (bootstrap/app.php).
|
*/

return [
    'proxies' => env('TRUSTED_PROXIES') ?: null,
];
