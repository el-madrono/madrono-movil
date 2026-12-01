<?php

namespace App\Support;

use Com\Tecnick\Barcode\Barcode;

/**
 * Genera el código de barras GS1-128 de las etiquetas como PNG en base64.
 *
 * Reemplaza a CodeItNow\BarcodeBundle (codeitnowin/barcode), que ya no existe en Packagist.
 * Recibe la misma cadena que usaban los controladores: identificadores de aplicación
 * concatenados y chr(29) (GS) después de cada campo de longitud variable.
 */
class BarcodeGs1128
{
    private const FNC1 = "\xF1";

    public function __construct(
        private string $cadena,
        private int $anchoModulo = 1,
        private int $alto = 50
    ) {
    }

    /** PNG en base64, para usar en <img src="data:image/png;base64,..."> */
    public function generate(): string
    {
        // GS1-128 = Code 128 que inicia con FNC1; el separador GS también se codifica como FNC1.
        $datos = self::FNC1 . str_replace(chr(29), self::FNC1, $this->cadena);

        $png = (new Barcode())
            ->getBarcodeObj('C128', $datos, -$this->anchoModulo, -$this->alto, 'black', [0, 10, 0, 10])
            ->setBackgroundColor('white')
            ->getPngData(false);

        return base64_encode($png);
    }

    /** Texto legible bajo el código: la cadena sin separadores GS */
    public function texto(): string
    {
        return str_replace(chr(29), '', $this->cadena);
    }
}
