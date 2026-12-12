<?php
require_once __DIR__ . '/vendor/autoload.php';
use Picqer\Barcode\BarcodeGeneratorPNG;

header('Content-Type: image/png');

$code = $_GET['code'] ?? '';
if ($code === '') {
    http_response_code(400);
    exit('Missing barcode code');
}

$generator = new BarcodeGeneratorPNG();
echo $generator->getBarcode($code, $generator::TYPE_CODE_128, 2, 60);
