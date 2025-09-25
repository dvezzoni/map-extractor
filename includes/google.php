<?php
class GoogleAPI {

    public static function searchAll($keyword, $province, $country, $free_text, $department = null) {
        @set_time_limit(30);
        $startAll = microtime(true);

        global $CONFIG;
        $useGrid = !empty($CONFIG['google']['grid_enabled']);
        $parts = array_filter([$keyword, $department, $province, $country], function($v){ return !!$v; });
        $query = $free_text ?: trim(implode(' ', $parts));

        // 1) Intento rápido con Text Search
        $probe = self::textSearchWithDetails($query);
        if ($probe && count($probe) > 0) return $probe;

        // 2) Fallback con Grid (acotado en tiempo y celdas)
        if ($useGrid) {
            $areaParts = array_filter([$department, $province, $country], function($v){ return !!$v; });
            $areaText = trim(implode(' ', $areaParts));
            if (!$areaText) $areaText = $country ?: $query;
            $res = self::gridSearchWithDetails($keyword ?: $query, $areaText, $startAll);
            if ($res && count($res) > 0) return $res;
        }

        // 3) Fallback final: otro Text Search (por si cambió el token)
        return self::textSearchWithDetails($query);
    }

    public static function textSearchWithDetails($query) {
        global $CONFIG;
        $key = $CONFIG['google']['api_key'];
        if (!$key) return [];

        $maxPages = max(1, min(3, (int)($CONFIG['google']['text_search_max_pages'] ?? 3)));
        $delay = max(1500, (int)($CONFIG['google']['text_search_delay_ms'] ?? 2000));
        $lang = $CONFIG['google']['language'] ?? 'es';
        $region = $CONFIG['google']['region'] ?? 'AR';

        $results = []; $page = 0; $nextPageToken = null; $seen = [];

        do {
            $params = [
                'query' => $query,
                'language' => $lang,
                'region' => $region,
                'key' => $key
            ];
            if ($nextPageToken) $params['pagetoken'] = $nextPageToken;
            $url = 'https://maps.googleapis.com/maps/api/place/textsearch/json?' . http_build_query($params);
            $payload = self::httpJson($url);
            $status = $payload['status'] ?? '';
            if ($status !== 'OK' && $status !== 'ZERO_RESULTS') break;

            foreach ($payload['results'] ?? [] as $it) {
                $placeId = $it['place_id'] ?? null;
                if (!$placeId || isset($seen[$placeId])) continue;
                $seen[$placeId] = true;
                $details = self::placeDetails($placeId, $lang, $region, $key);
                if ($details) $results[] = $details;
            }
            $nextPageToken = $payload['next_page_token'] ?? null;
            $page++;
            if ($nextPageToken && $page < $maxPages) usleep($delay * 1000);
        } while ($nextPageToken && $page < $maxPages);

        return $results;
    }

    public static function gridSearchWithDetails($keyword, $areaText, $startAll) {
        global $CONFIG;
        $key = $CONFIG['google']['api_key'];
        if (!$key) return [];

        $lang = $CONFIG['google']['language'] ?? 'es';
        $region = $CONFIG['google']['region'] ?? 'AR';

        // Parámetros acotados para rapidez
        $radius = max(1000, (int)($CONFIG['google']['grid_radius_m'] ?? 4000));
        $step   = max(800,  (int)($CONFIG['google']['grid_step_m'] ?? 6000));
        $maxCells = min(8, max(1,  (int)($CONFIG['google']['grid_max_cells'] ?? 25))); // cap 8
        $pagesPerCell = min(2, max(1, (int)($CONFIG['google']['max_pages_per_cell'] ?? 3))); // cap 2
        $delay = max(1500, (int)($CONFIG['google']['text_search_delay_ms'] ?? 2000));
        $maxTotal = max(10, (int)($CONFIG['google']['max_total_results'] ?? 50));

        $bounds = self::geocodeViewport($areaText, $key);
        if (!$bounds) {
            $center = self::geocodeLatLng($areaText, $key);
            if (!$center) return [];
            $grid = [ $center ];
        } else {
            $grid = self::buildGridPoints($bounds, $step);
            if (count($grid) > $maxCells) $grid = array_slice($grid, 0, $maxCells);
        }

        $seen = []; $results = [];
        foreach ($grid as $pt) {
            // Corte por tiempo total (20s)
            if ((microtime(true) - $startAll) > 20) break;

            $page = 0; $token = null;
            do {
                $params = [
                    'keyword' => $keyword,
                    'location' => $pt['lat'] . ',' . $pt['lng'],
                    'radius' => $radius,
                    'language' => $lang,
                    'key' => $key
                ];
                $url = 'https://maps.googleapis.com/maps/api/place/nearbysearch/json?' . http_build_query($params);
                if ($token) $url .= '&pagetoken=' . urlencode($token);
                $payload = self::httpJson($url);
                $status = $payload['status'] ?? '';
                if ($status !== 'OK' && $status !== 'ZERO_RESULTS') break;

                foreach (($payload['results'] ?? []) as $it) {
                    $placeId = $it['place_id'] ?? null;
                    if (!$placeId || isset($seen[$placeId])) continue;
                    $seen[$placeId] = true;
                    $details = self::placeDetails($placeId, $lang, $region, $key);
                    if ($details) $results[] = $details;
                    if (count($results) >= $maxTotal) return $results;
                }

                $token = $payload['next_page_token'] ?? null;
                $page++;
                if ($token && $page < $pagesPerCell) usleep($delay * 1000);
            } while ($token && $page < $pagesPerCell);
            if (count($results) >= $maxTotal) break;
        }

        return $results;
    }

    private static function geocodeViewport($address, $key) {
        $url = 'https://maps.googleapis.com/maps/api/geocode/json?' . http_build_query([
            'address' => $address,
            'key' => $key
        ]);
        $payload = self::httpJson($url);
        $res = $payload['results'][0] ?? null;
        if (!$res || empty($res['geometry']['viewport'])) return null;
        $vp = $res['geometry']['viewport'];
        return [
            'northeast' => $vp['northeast'],
            'southwest' => $vp['southwest']
        ];
    }

    private static function geocodeLatLng($address, $key) {
        $url = 'https://maps.googleapis.com/maps/api/geocode/json?' . http_build_query([
            'address' => $address,
            'key' => $key
        ]);
        $payload = self::httpJson($url);
        $res = $payload['results'][0] ?? null;
        if (!$res || empty($res['geometry']['location'])) return null;
        return $res['geometry']['location'];
    }

    private static function buildGridPoints($bounds, $step_m) {
        $ne = $bounds['northeast']; $sw = $bounds['southwest'];
        $minLat = min($ne['lat'], $sw['lat']);
        $maxLat = max($ne['lat'], $sw['lat']);
        $minLng = min($ne['lng'], $sw['lng']);
        $maxLng = max($ne['lng'], $sw['lng']);

        $avgLat = ($minLat + $maxLat) / 2.0;
        $degLat = $step_m / 111320.0;
        $degLng = $step_m / (111320.0 * max(0.1, cos(deg2rad($avgLat))));

        $pts = [];
        for ($lat = $minLat; $lat <= $maxLat; $lat += $degLat) {
            for ($lng = $minLng; $lng <= $maxLng; $lng += $degLng) {
                $pts[] = ['lat' => $lat, 'lng' => $lng];
            }
        }
        $center = ['lat' => $avgLat, 'lng' => ($minLng + $maxLng)/2.0];
        usort($pts, function($a, $b) use ($center) {
            $da = ($a['lat']-$center['lat'])**2 + ($a['lng']-$center['lng'])**2;
            $db = ($b['lat']-$center['lat'])**2 + ($b['lng']-$center['lng'])**2;
            return $da <=> $db;
        });
        return $pts;
    }

    private static function placeDetails($placeId, $lang, $region, $key) {
        $fields = [
            'place_id','name','formatted_address','international_phone_number',
            'formatted_phone_number','website','rating','user_ratings_total'
        ];
        $url = 'https://maps.googleapis.com/maps/api/place/details/json?' . http_build_query([
            'place_id' => $placeId,
            'language' => $lang,
            'region' => $region,
            'fields' => implode(',', $fields),
            'key' => $key
        ]);
        $payload = self::httpJson($url);
        $r = $payload['result'] ?? [];

        $phone = $r['international_phone_number'] ?? ($r['formatted_phone_number'] ?? null);
        return [
            'place_id' => $r['place_id'] ?? $placeId,
            'name' => $r['name'] ?? null,
            'address' => $r['formatted_address'] ?? null,'phone' => $phone,
            'website' => $r['website'] ?? null,'rating' => $r['rating'] ?? null,
            'user_ratings_total' => $r['user_ratings_total'] ?? null
        ];
    }

    private static function httpJson($url) {
        global $CONFIG;
        $verify = $CONFIG['google']['curl_verify_ssl'] ?? true;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => $verify ? 1 : 0,
            CURLOPT_SSL_VERIFYHOST => $verify ? 2 : 0,
            CURLOPT_HTTPHEADER => ['Accept: application/json']
        ]);
        $res = curl_exec($ch);
        if ($res === false) {
            error_log('GoogleAPI httpJson error: ' . curl_error($ch));
            curl_close($ch);
            return [];
        }
        curl_close($ch);
        $data = json_decode($res, true);
        if (!is_array($data)) { return []; }
        return $data;
    }
}
