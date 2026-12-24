<?php
$d = json_decode(file_get_contents('database/json/vehicle_dataset_details.json'), true);
print_r(array_keys($d));
