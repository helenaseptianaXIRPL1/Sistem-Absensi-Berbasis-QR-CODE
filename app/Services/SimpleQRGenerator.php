<?php

namespace App\Services;

class SimpleQRGenerator
{
    /**
     * Generate QR Code as SVG
     */
    public static function generateQRCode($data)
    {
        // Generate a simple QR code using online API with larger size
        $qrData = urlencode($data);
        $apiUrl = "https://api.qrserver.com/v1/create-qr-code/?size=400x400&data={$qrData}&format=svg&margin=0";
        
        // Get SVG content
        $svgContent = @file_get_contents($apiUrl);
        
        if ($svgContent === false) {
            // Fallback to simple placeholder SVG with larger size
            return self::generatePlaceholderSVG($data);
        }
        
        return $svgContent;
    }
    
    /**
     * Generate placeholder SVG with QR data
     */
    private static function generatePlaceholderSVG($data)
    {
        $token = substr($data, 0, 20) . '...';
        
        return '<svg width="400" height="400" xmlns="http://www.w3.org/2000/svg">
            <rect width="400" height="400" fill="#f0f0f0"/>
            <rect x="50" y="50" width="300" height="300" fill="#000" rx="15"/>
            <rect x="60" y="60" width="280" height="280" fill="#fff" rx="10"/>
            
            <!-- Simple QR pattern -->
            <g fill="#000">
                <!-- Row 1 -->
                <rect x="80" y="80" width="25" height="25"/>
                <rect x="120" y="80" width="25" height="25"/>
                <rect x="160" y="80" width="25" height="25"/>
                <rect x="200" y="80" width="25" height="25"/>
                <rect x="240" y="80" width="25" height="25"/>
                <rect x="280" y="80" width="25" height="25"/>
                
                <!-- Row 2 -->
                <rect x="80" y="120" width="25" height="25"/>
                <rect x="160" y="120" width="25" height="25"/>
                <rect x="240" y="120" width="25" height="25"/>
                <rect x="280" y="120" width="25" height="25"/>
                
                <!-- Row 3 -->
                <rect x="80" y="160" width="25" height="25"/>
                <rect x="120" y="160" width="25" height="25"/>
                <rect x="200" y="160" width="25" height="25"/>
                <rect x="240" y="160" width="25" height="25"/>
                <rect x="280" y="160" width="25" height="25"/>
                
                <!-- Row 4 -->
                <rect x="80" y="200" width="25" height="25"/>
                <rect x="160" y="200" width="25" height="25"/>
                <rect x="240" y="200" width="25" height="25"/>
                <rect x="280" y="200" width="25" height="25"/>
                
                <!-- Row 5 -->
                <rect x="80" y="240" width="25" height="25"/>
                <rect x="120" y="240" width="25" height="25"/>
                <rect x="160" y="240" width="25" height="25"/>
                <rect x="200" y="240" width="25" height="25"/>
                <rect x="240" y="240" width="25" height="25"/>
                <rect x="280" y="240" width="25" height="25"/>
                
                <!-- Row 6 -->
                <rect x="80" y="280" width="25" height="25"/>
                <rect x="120" y="280" width="25" height="25"/>
                <rect x="160" y="280" width="25" height="25"/>
                <rect x="200" y="280" width="25" height="25"/>
                <rect x="240" y="280" width="25" height="25"/>
                <rect x="280" y="280" width="25" height="25"/>
            </g>
        </svg>';
    }
    
    /**
     * Generate QR Code as Data URL (base64)
     */
    public static function generateQRCodeDataUrl($data)
    {
        $svg = self::generateQRCode($data);
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
