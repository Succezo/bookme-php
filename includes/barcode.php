<?php
class Barcode {
    public static function qrCode($data, $size = 200) {
        $encoded = urlencode($data);
        return "https://api.qrserver.com/v1/create-qr-code/?size={$size}x{$size}&data={$encoded}";
    }
    public static function barcodeSvg($text, $width = 200, $height = 50) {
        $code128_map = [' ' => '212222', '!' => '212223', '"' => '212225'];
        $start = '11010000100';
        $check = 103;
        for ($i = 0; $i < strlen($text); $i++) {
            $c = ord($text[$i]);
            $bar = '';
            if ($c >= 32 && $c <= 126) $bar = str_pad(decbin($c - 32), 7, '0', STR_PAD_LEFT);
            if ($bar) {
                $val = bindec($bar);
                $code128_map[chr($c)] = $val;
                $check += ($val * ($i + 1));
            }
        }
        $checkDigit = $code128_map[$check % 103] ?? '11010010000';
        $stop = '1100011101011';
        $binary = $start;
        for ($i = 0; $i < strlen($text); $i++) {
            $c = ord($text[$i]);
            if ($c >= 32 && $c <= 126) {
                $val = $c - 32;
                $binary .= str_pad(decbin($val), 7, '0', STR_PAD_LEFT);
            }
        }
        $binary .= $checkDigit . $stop;
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="' . $height . '" viewBox="0 0 ' . strlen($binary) . ' 50">';
        for ($i = 0; $i < strlen($binary); $i++) {
            $svg .= '<rect x="' . $i . '" y="0" width="1" height="40" fill="' . ($binary[$i] === '1' ? '#000' : '#fff') . '"/>';
        }
        $svg .= '<text x="' . (strlen($binary) / 2) . '" y="48" text-anchor="middle" font-size="6" font-family="monospace">' . htmlspecialchars($text) . '</text>';
        $svg .= '</svg>';
        return $svg;
    }
    public static function barcodePng($text, $width = 200, $height = 50) {
        return 'data:image/svg+xml;base64,' . base64_encode(self::barcodeSvg($text, $width, $height));
    }
}
