<?php
// --- Section Descriptions ---
$section_descriptions = [
    'pistol' => 'A handheld firearm designed for self defense or target shooting, typically with a short barrel and magazine holding multiple rounds',
    'revolver' => 'A handheld firearm with a rotating cylinder holding multiple cartridges, known for its reliability and simplicity',
    'SMG' => 'A compact automatic firearm firing pistol-caliber cartridges, optimized for close-quarters maneuverability and a high rate of fire',
    'shotgun' => 'A long-barreled firearm designed to shoot a spread of pellets or a single slug, commonly used for hunting and sport shooting',
    'rifle' => 'A long-barreled firearm designed for precision shooting, often used for hunting, sport shooting, and military applications',
    'sniper' => 'A precision long-range rifle built for extreme accuracy and single-shot engagement at extended distances',
    'LMG' => 'A squad-support automatic weapon providing sustained suppressive fire for area denial and unit support',
    'melee' => 'A hand-held close-combat weapon used for silent or immediate short-range engagement',
    'loadout' => 'A tailored set of weapons, gear, non-lethal ordnance, and equipment prepared for a specific combat role or mission'
];

$products = [];
$image_base_dir = '../AimazonAdmin/';

// ✅ Ensure PDO connection exists
if (isset($conn) && $conn instanceof PDO) {
    try {
        $stmt = $conn->query("SELECT prod_id, prod_title, prod_category, prod_price, image_path, prod_desc FROM product_list ORDER BY prod_category ASC, prod_title ASC");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $cat = $row['prod_category'] ?: 'uncategorized';

            $image_name = basename($row['image_path']);
            $final_image_path = $image_base_dir . './uploads/' . $image_name;

            $products[$cat][] = [
                'id' => (string) $row['prod_id'],
                'name' => $row['prod_title'],
                'price' => (float) $row['prod_price'],
                'image' => $final_image_path,
                'description' => $row['prod_desc'] ?? ''
            ];
        }
    } catch (PDOException $e) {
        error_log("Database query failed: " . $e->getMessage());
    }
}

// --- Fallback if DB is unavailable or empty ---
if (empty($products)) {
    $products = [
        'pistol' => [
            ['id' => 'pistol-1', 'name' => 'Glock 17', 'price' => 24000, 'image' => 'img/glck17.png', 'description' => 'Glock 17 is a 9×19mm, polymer-framed, striker-fired pistol...'],
            ['id' => 'pistol-2', 'name' => 'Beretta 92FS', 'price' => 24600, 'image' => 'img/beretta.png', 'description' => 'The Beretta 92/92FS is a reliable 9×19mm service pistol...'],
            ['id' => 'pistol-3', 'name' => 'SIG Sauer P320', 'price' => 23800, 'image' => 'img/ssig.png', 'description' => 'The SIG Sauer P320 is a modular, striker-fired pistol...']
        ],
        'revolver' => [
            ['id' => 'revolver-1', 'name' => 'Smith & Wesson Model 686', 'price' => 87200, 'image' => 'img/686.png', 'description' => 'The Smith & Wesson Model 686 is an L-frame revolver...'],
            ['id' => 'revolver-2', 'name' => 'Colt Python', 'price' => 88100, 'image' => 'img/coly.png', 'description' => 'The Colt Python is a premium double-action revolver...']
        ]
        // You can include other categories here
    ];
}
?>