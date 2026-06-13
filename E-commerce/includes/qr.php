<?php
// ============================================================
// ShopEase AI — QR Code Generator Helper
// ============================================================

class ShopEaseQR {
    public static function getUrl(string $data, int $size = 200): string {
        return 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . 'x' . $size . '&data=' . urlencode($data);
    }
}
