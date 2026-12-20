<?php
/**
 * Terengganu place list for the AI Tour Guide's "vouchers nearby" feature.
 *
 * Each place has approximate map coordinates (good to a few hundred metres,
 * enough to rank vouchers by distance) and the words visitors may type for it
 * in English, Bahasa Malaysia and Chinese. Aliases are matched as whole words
 * (case-insensitive); Chinese aliases are matched anywhere in the text.
 *
 * kind: spot   = a single landmark or neighbourhood (most specific)
 *       island = an island
 *       town   = a town or district (least specific)
 * When a message or address names more than one place, the most specific
 * kind wins, then the longest alias.
 *
 * Merchant addresses are matched against this same list to place each
 * merchant on the map, so adding a town here also helps merchants there.
 */
return [
    // "Nearby" means within this many km in a straight line.
    'max_km' => 30,
    // When nothing is that close, the guide still shows the closest vouchers
    // if they are within this many km; past it, it just says none are near.
    'closest_max_km' => 80,

    'places' => [
        // ── Kuala Terengganu city ──────────────────────────────────────────
        'kuala-terengganu' => [
            'kind' => 'town', 'lat' => 5.3302, 'lng' => 103.1408,
            'name' => ['en' => 'Kuala Terengganu', 'ms' => 'Kuala Terengganu', 'zh' => '瓜拉登嘉楼'],
            'aliases' => ['kuala terengganu', 'kuala trengganu', 'k. terengganu', 'k.terengganu', 'kt', 'bandar kuala terengganu', '瓜拉登嘉楼', '瓜登'],
        ],
        'pasar-payang' => [
            'kind' => 'spot', 'lat' => 5.3343, 'lng' => 103.1386,
            'name' => ['en' => 'Pasar Payang', 'ms' => 'Pasar Payang', 'zh' => '帕扬巴刹'],
            'aliases' => ['pasar payang', 'pasar besar kedai payang', 'payang market', 'payang', '帕扬巴刹', '巴刹帕扬', '帕扬'],
        ],
        'chinatown' => [
            'kind' => 'spot', 'lat' => 5.3357, 'lng' => 103.1381,
            'name' => ['en' => 'Chinatown (Kampung Cina)', 'ms' => 'Kampung Cina', 'zh' => '唐人街'],
            'aliases' => ['chinatown', 'china town', 'kampung cina', 'kampong cina', 'kg cina', 'kg. cina', 'jalan kampung cina', '唐人街', '中国村'],
        ],
        'bukit-puteri' => [
            'kind' => 'spot', 'lat' => 5.3361, 'lng' => 103.1413,
            'name' => ['en' => 'Bukit Puteri', 'ms' => 'Bukit Puteri', 'zh' => '公主山'],
            'aliases' => ['bukit puteri', 'istana maziah', 'maziah palace', '公主山'],
        ],
        'masjid-kristal' => [
            'kind' => 'spot', 'lat' => 5.3193, 'lng' => 103.1225,
            'name' => ['en' => 'Masjid Kristal', 'ms' => 'Masjid Kristal', 'zh' => '水晶清真寺'],
            'aliases' => ['masjid kristal', 'crystal mosque', 'pulau wan man', 'taman tamadun islam', 'islamic civilisation park', 'islamic civilization park', 'tti', '水晶清真寺', '伊斯兰文明公园'],
        ],
        'pulau-duyong' => [
            'kind' => 'spot', 'lat' => 5.3370, 'lng' => 103.1270,
            'name' => ['en' => 'Pulau Duyong', 'ms' => 'Pulau Duyong', 'zh' => '杜勇岛'],
            'aliases' => ['pulau duyong', 'duyong', 'jambatan angkat', 'drawbridge', 'kuala terengganu drawbridge', '杜勇岛', '吊桥'],
        ],
        'losong' => [
            'kind' => 'spot', 'lat' => 5.3160, 'lng' => 103.1100,
            'name' => ['en' => 'Losong', 'ms' => 'Losong', 'zh' => '罗松'],
            'aliases' => ['losong', 'kampung losong', 'muzium negeri terengganu', 'terengganu state museum', 'state museum', '罗松', '登嘉楼州博物馆'],
        ],
        'batu-burok' => [
            'kind' => 'spot', 'lat' => 5.3195, 'lng' => 103.1520,
            'name' => ['en' => 'Batu Burok Beach', 'ms' => 'Pantai Batu Burok', 'zh' => '峇都布洛海滩'],
            'aliases' => ['batu burok', 'pantai batu burok', 'batu buruk', 'pantai batu buruk', '峇都布洛'],
        ],
        'seberang-takir' => [
            'kind' => 'spot', 'lat' => 5.3470, 'lng' => 103.1350,
            'name' => ['en' => 'Seberang Takir', 'ms' => 'Seberang Takir', 'zh' => '实博朗打吉'],
            'aliases' => ['seberang takir', 'kuala nerus', '瓜拉尼勒'],
        ],
        'airport-kt' => [
            'kind' => 'spot', 'lat' => 5.3826, 'lng' => 103.1033,
            'name' => ['en' => 'Sultan Mahmud Airport', 'ms' => 'Lapangan Terbang Sultan Mahmud', 'zh' => '苏丹马末机场'],
            'aliases' => ['sultan mahmud airport', 'kuala terengganu airport', 'lapangan terbang sultan mahmud', 'lapangan terbang', 'airport', 'gong badak', '机场', '苏丹马末机场'],
        ],
        'tok-jembal' => [
            'kind' => 'spot', 'lat' => 5.3960, 'lng' => 103.0940,
            'name' => ['en' => 'Tok Jembal Beach', 'ms' => 'Pantai Tok Jembal', 'zh' => '托津巴尔海滩'],
            'aliases' => ['tok jembal', 'pantai tok jembal'],
        ],

        // ── Islands ────────────────────────────────────────────────────────
        'pulau-redang' => [
            'kind' => 'island', 'lat' => 5.7830, 'lng' => 103.0160,
            'name' => ['en' => 'Pulau Redang', 'ms' => 'Pulau Redang', 'zh' => '热浪岛'],
            'aliases' => ['pulau redang', 'redang island', 'redang', 'teluk dalam', 'pasir panjang redang', '热浪岛', '热浪'],
        ],
        'pulau-perhentian' => [
            'kind' => 'island', 'lat' => 5.9100, 'lng' => 102.7400,
            'name' => ['en' => 'Pulau Perhentian', 'ms' => 'Pulau Perhentian', 'zh' => '停泊岛'],
            'aliases' => ['pulau perhentian', 'perhentian island', 'perhentian islands', 'perhentian', 'perhentian kecil', 'perhentian besar', 'long beach', '停泊岛', '停泊'],
        ],
        'pulau-lang-tengah' => [
            'kind' => 'island', 'lat' => 5.7930, 'lng' => 102.8960,
            'name' => ['en' => 'Pulau Lang Tengah', 'ms' => 'Pulau Lang Tengah', 'zh' => '浪中岛'],
            'aliases' => ['pulau lang tengah', 'lang tengah', '浪中岛'],
        ],
        'pulau-kapas' => [
            'kind' => 'island', 'lat' => 5.2170, 'lng' => 103.2640,
            'name' => ['en' => 'Pulau Kapas', 'ms' => 'Pulau Kapas', 'zh' => '卡帕斯岛'],
            'aliases' => ['pulau kapas', 'kapas island', '卡帕斯岛', '棉花岛'],
        ],
        'pulau-bidong' => [
            'kind' => 'island', 'lat' => 5.6200, 'lng' => 103.0600,
            'name' => ['en' => 'Pulau Bidong', 'ms' => 'Pulau Bidong', 'zh' => '比东岛'],
            'aliases' => ['pulau bidong', 'bidong', '比东岛'],
        ],

        // ── Towns along the coast and inland ───────────────────────────────
        'kuala-besut' => [
            'kind' => 'town', 'lat' => 5.8300, 'lng' => 102.5600,
            'name' => ['en' => 'Kuala Besut', 'ms' => 'Kuala Besut', 'zh' => '瓜拉勿述'],
            'aliases' => ['kuala besut', 'besut', 'jerteh', 'bukit keluang', '瓜拉勿述', '勿述'],
        ],
        'merang' => [
            'kind' => 'town', 'lat' => 5.5300, 'lng' => 102.9500,
            'name' => ['en' => 'Merang', 'ms' => 'Merang', 'zh' => '美浪'],
            'aliases' => ['merang', 'penarik', 'setiu', 'permaisuri', 'bandar permaisuri', '美浪', '实兆'],
        ],
        'marang' => [
            'kind' => 'town', 'lat' => 5.2060, 'lng' => 103.2050,
            'name' => ['en' => 'Marang', 'ms' => 'Marang', 'zh' => '马江'],
            'aliases' => ['marang', '马江'],
        ],
        'rantau-abang' => [
            'kind' => 'town', 'lat' => 4.8700, 'lng' => 103.3900,
            'name' => ['en' => 'Rantau Abang', 'ms' => 'Rantau Abang', 'zh' => '兰道亚邦'],
            'aliases' => ['rantau abang', '兰道亚邦'],
        ],
        'dungun' => [
            'kind' => 'town', 'lat' => 4.7600, 'lng' => 103.4200,
            'name' => ['en' => 'Dungun', 'ms' => 'Dungun', 'zh' => '龙运'],
            'aliases' => ['dungun', 'kuala dungun', 'tanjung jara', 'teluk bidara', '龙运'],
        ],
        'paka' => [
            'kind' => 'town', 'lat' => 4.6400, 'lng' => 103.4400,
            'name' => ['en' => 'Paka', 'ms' => 'Paka', 'zh' => '巴加'],
            'aliases' => ['paka', '巴加'],
        ],
        'kerteh' => [
            'kind' => 'town', 'lat' => 4.5100, 'lng' => 103.4500,
            'name' => ['en' => 'Kerteh', 'ms' => 'Kerteh', 'zh' => '甘地'],
            'aliases' => ['kerteh', 'kertih', '甘地'],
        ],
        'kemaman' => [
            'kind' => 'town', 'lat' => 4.2300, 'lng' => 103.4200,
            'name' => ['en' => 'Kemaman', 'ms' => 'Kemaman', 'zh' => '甘马挽'],
            'aliases' => ['kemaman', 'chukai', 'kijal', 'cherating', '甘马挽', '珍拉丁'],
        ],
        'kuala-berang' => [
            'kind' => 'town', 'lat' => 5.0700, 'lng' => 103.0100,
            'name' => ['en' => 'Kuala Berang', 'ms' => 'Kuala Berang', 'zh' => '瓜拉勿朗'],
            'aliases' => ['kuala berang', 'hulu terengganu', '瓜拉勿朗', '乌鲁登嘉楼'],
        ],
        'tasik-kenyir' => [
            'kind' => 'spot', 'lat' => 5.0430, 'lng' => 102.9200,
            'name' => ['en' => 'Tasik Kenyir', 'ms' => 'Tasik Kenyir', 'zh' => '肯逸湖'],
            'aliases' => ['tasik kenyir', 'kenyir lake', 'lake kenyir', 'kenyir', 'pengkalan gawi', 'gawi jetty', '肯逸湖', '肯逸'],
        ],
    ],
];
