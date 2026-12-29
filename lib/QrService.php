<?php
require_once __DIR__ . '/../vendor/autoload.php';
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;

class QrService
{
    public static function dataUri($texte, $taille = 150)
    {
        return (new Builder(writer: new PngWriter(), data: $texte, size: $taille, margin: 4))->build()->getDataUri();
    }
}
