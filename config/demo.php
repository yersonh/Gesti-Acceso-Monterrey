<?php
/**
 * Con DEMO_MODE=true agrega un aviso fijo a todas las páginas HTML.
 * Las descargas (PDF, Excel) y las respuestas JSON no se tocan.
 */
function demo_agregar_aviso(string $salida): string
{
    foreach (headers_list() as $cabecera) {
        if (stripos($cabecera, 'Content-Type:') === 0 && stripos($cabecera, 'text/html') === false) {
            return $salida;
        }
    }

    $posicion = strripos($salida, '</body>');
    if ($posicion === false) {
        return $salida;
    }

    $aviso = '<div role="note" style="position:fixed;left:0;right:0;bottom:0;z-index:2147483647;pointer-events:none;'
           . 'background:rgba(185,28,28,.95);color:#fff;text-align:center;font:700 12px/1.4 system-ui,sans-serif;padding:5px 8px">'
           . 'DEMOSTRACIÓN · Sitio de prueba sin validez oficial · No ingrese datos personales reales</div>';

    return substr($salida, 0, $posicion) . $aviso . substr($salida, $posicion);
}

if (getenv('DEMO_MODE') === 'true') {
    ob_start('demo_agregar_aviso');
}
