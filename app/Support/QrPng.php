<?php

namespace App\Support;

use Com\Tecnick\Barcode\Barcode;

/**
 * Código QR como PNG en base64.
 *
 * Reemplaza a CodeItNow\BarcodeBundle\Utils\QrCode (codeitnowin/barcode), que ya no existe en Packagist.
 * Mantiene getContentType() y generate() para que las vistas sigan usando:
 *   <img src="data:{{ $qrCode->getContentType().';base64,'.$qrCode->generate() }}">
 */
class QrPng
{
    /**
     * @param string $texto      Contenido del QR
     * @param int    $tamano     Ancho y alto con que se muestra en la vista, en píxeles (ver tamano())
     * @param string $correccion Nivel de corrección de errores: L, M, Q o H
     */
    public function __construct(
        private string $texto,
        private int $tamano = 70,
        private string $correccion = 'H'
    ) {
    }

    public function getContentType(): string
    {
        return 'image/png';
    }

    /** Tamaño de presentación; la imagen se genera más grande para que los módulos queden nítidos */
    public function tamano(): int
    {
        return $this->tamano;
    }

    public function generate(): string
    {
        // Módulos de 6 px enteros: si se forzara la imagen a 70 px, cada módulo quedaría en ~1,4 px y se vería borroso.
        $png = (new Barcode())
            ->getBarcodeObj('QRCODE,' . $this->correccion, $this->texto, -6, -6, 'black')
            ->setBackgroundColor('white')
            ->getPngData(false);

        return base64_encode($png);
    }
}
