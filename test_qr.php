<?php

require_once 'vendor/autoload.php';

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Common\EccLevel;

try {
    echo "Testing QR Code Generation...\n";
    
    // Test data
    $qrData = json_encode([
        'token' => 'test-token-123',
        'lat' => -6.493824578955157,
        'lng' => 106.86214638482521,
        'radius' => 50,
        'valid_from' => '2026-05-10 08:00',
        'valid_until' => '2026-05-10 17:00',
        'type' => 'static',
    ]);

    echo "QR Data: " . $qrData . "\n";

    // Generate QR Code
    $options = new QROptions([
        'eccLevel' => EccLevel::M,
        'outputType' => QRCode::OUTPUT_IMAGE_PNG,
        'version' => QRCode::VERSION_AUTO,
        'scale' => 10,
        'imageBase64' => true,
    ]);

    $qrcode = new QRCode($options);
    $qrImage = $qrcode->render($qrData);

    echo "QR Generated successfully!\n";
    echo "Image length: " . strlen($qrImage) . " characters\n";
    echo "Image starts with: " . substr($qrImage, 0, 30) . "...\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}
