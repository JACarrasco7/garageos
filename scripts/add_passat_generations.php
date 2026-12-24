<?php
$json = json_decode(file_get_contents("database/json/vehicle_database.json"), true);
$passat = $json["Volkswagen"]["Passat"];

$passat["generations"][] = [
    "name" => "B5",
    "also_known_as" => "Typ 3B/3BG",
    "years" => ["start" => 1996, "end" => 2005],
    "type_codes" => ["3B", "3BG"],
    "platforms" => ["PL45", "PL46"],
    "engines" => [
        ["displacement" => "1.6", "fuel_type" => "FSI", "power_range" => [85, 85]],
        ["displacement" => "1.9", "fuel_type" => "TDI", "power_range" => [66, 96]],
        ["displacement" => "2.0", "fuel_type" => "TDI", "power_range" => [103, 103]]
    ]
];

$passat["generations"][] = [
    "name" => "B6",
    "also_known_as" => "Typ 3C",
    "years" => ["start" => 2005, "end" => 2010],
    "type_codes" => ["3C", "3C5"],
    "platforms" => ["PQ46"],
    "engines" => [
        ["displacement" => "1.4", "fuel_type" => "TSI", "power_range" => [90, 125]],
        ["displacement" => "1.8", "fuel_type" => "TSI", "power_range" => [118, 118]],
        ["displacement" => "2.0", "fuel_type" => "TDI", "power_range" => [103, 125]]
    ]
];

$passat["generations"][] = [
    "name" => "B7",
    "also_known_as" => "Typ 36",
    "years" => ["start" => 2010, "end" => 2014],
    "type_codes" => ["36"],
    "platforms" => ["PQ46"],
    "engines" => [
        ["displacement" => "1.4", "fuel_type" => "TSI", "power_range" => [90, 122]],
        ["displacement" => "1.8", "fuel_type" => "TSI", "power_range" => [112, 118]],
        ["displacement" => "2.0", "fuel_type" => "TDI", "power_range" => [103, 140]],
        ["displacement" => "1.4", "fuel_type" => "GTE", "power_range" => [150, 150]]
    ]
];

$passat["generations"][] = [
    "name" => "B8",
    "also_known_as" => "Typ 3G",
    "years" => ["start" => 2014, "end" => 2023],
    "type_codes" => ["3G", "3G5", "3G7"],
    "platforms" => ["MQB"],
    "engines" => [
        ["displacement" => "1.4", "fuel_type" => "TSI", "power_range" => [110, 110]],
        ["displacement" => "1.5", "fuel_type" => "TSI", "power_range" => [110, 130]],
        ["displacement" => "2.0", "fuel_type" => "TSI", "power_range" => [140, 206]],
        ["displacement" => "2.0", "fuel_type" => "TDI", "power_range" => [110, 150]],
        ["displacement" => "1.4", "fuel_type" => "GTE", "power_range" => [150, 150]]
    ]
];

$json["Volkswagen"]["Passat"] = $passat;
file_put_contents("database/json/vehicle_database.json", json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo "OK\n";
