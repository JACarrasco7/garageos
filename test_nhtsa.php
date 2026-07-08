<?php $r=file_get_contents("https://vpic.nhtsa.dot.gov/api/vehicles/GetModelsForMakeYear/make/VOLKSWAGEN/modelyear/2020?format=json");$d=json_decode($r,1);print_r(array_keys($d["Results"][0]));
<?php
$client = new GuzzleHttp\Client(['timeout' => 10]);
$resp = $client->get('https://vpic.nhtsa.dot.gov/api/vehicles/GetMakesForVehicleType/car?format=json');
$data = json_decode($resp->getBody(), true);
echo 'Status: '.$resp->getStatusCode().' Count: '.count($data['Results'])."\n";
echo 'Keys: '.implode(', ', array_keys($data['Results'][0]));
