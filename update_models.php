<?php
$file = 'storage/app/car-data.json';
$data = json_decode(file_get_contents($file), true);

$new = [
'Toyota'=>['Yaris'=>['versions'=>['Active Tech','Style','GR SPORT'],'engines'=>['1.5 Hybrid 116CV']],'Corolla'=>['versions'=>['Active Tech','Style','GR SPORT'],'engines'=>['1.8 Hybrid 140CV','2.0 Hybrid 196CV']],'RAV4'=>['versions'=>['Active Tech','Style','GR SPORT'],'engines'=>['2.0 Hybrid 197CV','2.5 Hybrid 222CV']]],
'Ford'=>['Focus'=>['versions'=>['Trend','Titanium','ST-Line','Active'],'engines'=>['1.0 EcoBoost 125CV','1.5 EcoBoost 150CV']],'Kuga'=>['versions'=>['Trend','Titanium','ST-Line','Active'],'engines'=>['1.5 EcoBoost 150CV','2.5 Duratec 225CV']]],
'Renault'=>['Clio'=>['versions'=>['Life','Zen','Intens','Esprit Alpine'],'engines'=>['1.0 SCe 65CV','1.0 TCe 90CV','1.6 E-Tech 145CV']],'Captur'=>['versions'=>['Life','Zen','Intens','Esprit Alpine'],'engines'=>['1.0 TCe 90CV','1.3 TCe 140CV']]],
'Peugeot'=>['208'=>['versions'=>['Active','Allure','GT Line','GT'],'engines'=>['1.2 PureTech 100CV','1.2 PureTech 130CV','e-208 136CV']],'308'=>['versions'=>['Active','Allure','GT Line','GT'],'engines'=>['1.2 PureTech 130CV','1.6 Hybrid 180CV']]],
'Opel'=>['Corsa'=>['versions'=>['Edition','GS','GS Line','Ultimate'],'engines'=>['1.2 Turbo 100CV','1.2 Turbo 130CV']],'Mokka'=>['versions'=>['Edition','GS','GS Line','Ultimate'],'engines'=>['1.2 Turbo 100CV','1.2 Turbo 130CV']]],
'Hyundai'=>['Tucson'=>['versions'=>['Klass','Maxx','N Line','Style'],'engines'=>['1.5 T-GDi 150CV','1.6 T-GDi 230CV']],'Kona'=>['versions'=>['Klass','Maxx','N Line','N'],'engines'=>['1.0 T-GDi 100CV','1.6 T-GDi 198CV']]],
'Kia'=>['Sportage'=>['versions'=>['Concept','Drive','Tecno','GT Line'],'engines'=>['1.5 T-GDi 150CV','1.6 T-GDi 230CV']],'Ceed'=>['versions'=>['Concept','Drive','Tecno','GT'],'engines'=>['1.0 T-GDi 100CV','1.5 T-GDi 160CV']]],
'Nissan'=>['Qashqai'=>['versions'=>['Visia','Acenta','N-Connecta','Tekna'],'engines'=>['1.3 DIG-T 140CV','1.5 e-Power 190CV']]],
'Volvo'=>['XC40'=>['versions'=>['Essential','Plus','Ultimate'],'engines'=>['T2 129CV','B3 163CV']]],
'Dacia'=>['Sandero'=>['versions'=>['Essential','Expression','Extreme'],'engines'=>['1.0 SCe 65CV','1.0 TCe 90CV']],'Duster'=>['versions'=>['Essential','Expression','Extreme','Journey'],'engines'=>['1.0 TCe 90CV','1.3 TCe 130CV']]],
'Skoda'=>['Octavia'=>['versions'=>['Essence','Selection','Sportline','RS'],'engines'=>['1.5 TSI 150CV','2.0 TSI 190CV']],'Fabia'=>['versions'=>['Essence','Selection','Monte Carlo'],'engines'=>['1.0 TSI 95CV','1.0 TSI 110CV']]],
'Mazda'=>['3'=>['versions'=>['Prime-Line','Centre-Line','Exclusive-Line','Homura'],'engines'=>['2.0 e-Skyactiv G 122CV','2.0 e-Skyactiv G 150CV']],'CX-5'=>['versions'=>['Prime-Line','Centre-Line','Exclusive-Line','Homura'],'engines'=>['2.0 Skyactiv-G 165CV','2.2 Skyactiv-D 150CV']]],
'Honda'=>['Civic'=>['versions'=>['Elegance','Advance','Type R'],'engines'=>['2.0 e:HEV 184CV']]],
];

$data['models'] = array_merge($data['models'] ?? [], $new);
file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo "OK: ".count($data['brands'])." brands, models for ".count($data['models'])." brands\n";
