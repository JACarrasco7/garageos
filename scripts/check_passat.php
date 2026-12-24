<?php
$j = json_decode(file_get_contents("database/json/vehicle_database.json"), true);
echo "Generations: " . count($j["Volkswagen"]["Passat"]["generations"]) . "\n";
foreach ($j["Volkswagen"]["Passat"]["generations"] as $g) {
    echo " - " . $g["name"] . "\n";
}
