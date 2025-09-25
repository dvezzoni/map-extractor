<?php
class Helpers {
    public static function humanType($type) {
        if (!$type) return '';
        $map = [
            'hair_care' => 'Peluquería/Barbería',
            'beauty_salon' => 'Salón de belleza',
            'restaurant' => 'Restaurante',
            'bar' => 'Bar',
            'cafe' => 'Cafetería',
            'store' => 'Comercio',
            'gym' => 'Gimnasio',
            'lodging' => 'Alojamiento',
            'shopping_mall' => 'Shopping',
            'supermarket' => 'Supermercado',
            'bank' => 'Banco'
        ];
        return $map[$type] ?? ucwords(str_replace('_', ' ', $type));
    }
    public static function humanHours($openingHoursJson) {
        if (!$openingHoursJson) return '';
        $obj = json_decode($openingHoursJson, true);
        if (!$obj) return '';
        if (!empty($obj['weekday_text'])) return implode('; ', $obj['weekday_text']);
        return '';
    }
    public static function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}
