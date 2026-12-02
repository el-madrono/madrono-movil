<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Support\BarcodeGs1128;

class EtiquetasController extends Controller
{
    public function gs1128(Request $request) {
        $token = $request->query('token');
        $descripcion = $request->query('descripcion', '');
        $referencia = $request->query('referencia', '');
        $unidades = $request->query('unidades', '');
        $lote = $request->query('lote', '');
        $peso = $request->query('peso', '');
        $f_venc = $request->query('f_venc', '');
        $ean14 = $request->query('ean14', '');
        // Opcional: si viene, se muestra en la etiqueta y el código de barras usa la estructura con AI 90
        $ubicacion = trim((string) $request->query('ubicacion', ''));
        $consecutivo = trim((string) $request->query('consecutivo', '')); // Obligatorio solo cuando viene ubicacion
        // Opcional: encabezado de la etiqueta, siempre en mayúscula; si no viene se mantiene el de siempre
        $razonsocial = trim((string) $request->query('razonsocial', ''));
        $razonsocial = mb_strtoupper($razonsocial !== '' ? $razonsocial : 'Avícola El Madroño S.A.', 'UTF-8');

        //if ($token == md5('123456')) {
        if ($token == '123456') {
            $f_venc = $this->fechaVencimiento($f_venc);

            if ($ubicacion !== '') {
                // "90" + referencia(10) + peso(6, 3 enteros y 3 decimales) + unidades(6) + lote(5) + consecutivo(10)
                if ($consecutivo === '') {
                    abort(404);
                }
                $peso_c = $this->partesPeso($peso, 3, 3);
                $cadena = '90'
                    . $this->campoFijo($referencia, 10)
                    . str_pad($peso_c[0], 3, '0', STR_PAD_LEFT) . str_pad($peso_c[1], 3, '0', STR_PAD_RIGHT)
                    . $this->campoFijo($unidades, 6)
                    . $this->campoFijo($lote, 5)
                    . $this->campoFijo($consecutivo, 10);
            } else {
                $peso_c = $this->partesPeso($peso, 4, 2);
                $cadena = '02' . $ean14 . '3102' . str_pad($peso_c[0], 4, '0', STR_PAD_LEFT) . str_pad($peso_c[1], 2, '0', STR_PAD_RIGHT) . '37'. $unidades . chr(29) . '17' . $f_venc->format('ymd');
            }

            $barcode = new BarcodeGs1128($cadena);
            return view('etiquetas.gs1128')->with(compact('cadena', 'descripcion', 'referencia', 'unidades', 'lote', 'peso', 'f_venc', 'ean14', 'barcode', 'ubicacion', 'razonsocial'));
        } else {
            abort(403);
        }
    }

    public function ean14(Request $request) {
        $token = $request->query('token');
        $referencia = $request->query('referencia', '');
        $descripcion = $request->query('descripcion', '');
        $prefijo = $request->query('prefijo', '');
        $peso = $request->query('peso', '');

        //if ($token == md5('123456')) {
        if ($token == '123456') {
            $peso_c = $this->partesPeso($peso, 2, 3);

            $cadenaValidar = $prefijo . str_pad($peso_c[0], 2, '0', STR_PAD_LEFT) . str_pad($peso_c[1], 3, '0', STR_PAD_RIGHT);
            $sumatoria = 0;
            $digitoVerificacion = 0;

            for ($i = strlen($cadenaValidar); $i > 0; $i--) { 
                $caracter = substr($cadenaValidar, $i-1, 1);
                if($i % 2 == 0) {
                    $sumatoria = $sumatoria + ($caracter * 1);
                } else {
                    $sumatoria = $sumatoria + ($caracter * 3);
                }
            }

            if($sumatoria % 10 == 0) {
                $digitoVerificacion = 0;
            } else {
                $digitoVerificacion = 10 - ($sumatoria % 10);
            }

            $cadena = '01' . $cadenaValidar . $digitoVerificacion;
            
            $barcode = new BarcodeGs1128($cadena, 2, 50);
            return view('etiquetas.ean14')->with(compact('cadena', 'descripcion', 'referencia', 'peso', 'prefijo', 'barcode'));
        } else {
            abort(403);
        }
    }

    /**
     * Separa el peso en parte entera y decimal ("25", "25.5" o "25,5").
     * Aborta con 404 si no es numérico o si la parte entera supera los dígitos que admite el código.
     */
    private function partesPeso($peso, $maxEnteros, $decimales)
    {
        $peso = str_replace(',', '.', trim((string) $peso));
        if (!preg_match('/^\d+(\.\d*)?$/', $peso)) {
            abort(404);
        }
        $partes = explode('.', $peso);
        if (strlen($partes[0]) > $maxEnteros) {
            abort(404);
        }
        return [$partes[0], substr($partes[1] ?? '', 0, $decimales)];
    }

    /** Valor rellenado con ceros a la izquierda hasta $longitud; aborta con 404 si es más largo o no es ASCII imprimible */
    private function campoFijo($valor, $longitud)
    {
        $valor = trim((string) $valor);
        if (strlen($valor) > $longitud || !preg_match('/^[\x20-\x7E]*$/', $valor)) {
            abort(404);
        }
        return str_pad($valor, $longitud, '0', STR_PAD_LEFT);
    }

    /** Fecha de vencimiento en d/m/Y (o Ymd); aborta con 404 si no es válida */
    private function fechaVencimiento($valor)
    {
        foreach (['d/m/Y', 'Ymd'] as $formato) {
            $fecha = \DateTime::createFromFormat('!' . $formato, (string) $valor);
            if ($fecha && $fecha->format($formato) === $valor) {
                return $fecha;
            }
        }
        abort(404);
    }
}
