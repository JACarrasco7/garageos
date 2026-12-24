<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class EnhancedVehicleDatabase
{
    private array $vehicleDatabase = [];

    /**
     * Build comprehensive vehicle database with relationships
     */
    public function buildVolkswagenDatabase(): array
    {
        $this->vehicleDatabase = [
            'Volkswagen' => [
                'Golf' => $this->buildGolfData(),
                'Polo' => $this->buildPoloData(),
                'Passat' => $this->buildPassatData(),
                'Beetle' => $this->buildBeetleData(),
                'Tiguan' => $this->buildTiguanData(),
                'Corrado' => $this->buildCorradoData(),
                'Scirocco' => $this->buildSciroccoData(),
                'Jetta' => $this->buildJettaData(),
                'Touareg' => $this->buildTouaregData(),
                'Touran' => $this->buildTouranData(),
                'Sharan' => $this->buildSharanData(),
                'T-Roc' => $this->buildTRocData(),
                'Atlas' => $this->buildAtlasData(),
                'ID.3' => $this->buildID3Data(),
                'ID.4' => $this->buildID4Data(),
            ],
            'Seat' => [
                'Leon' => $this->buildSeatLeonData(),
                'Ibiza' => $this->buildSeatIbizaData(),
                'Toledo' => $this->buildSeatToledoData(),
                'Arona' => $this->buildSeatAronaData(),
                'Ateca' => $this->buildSeatAtecaData(),
                'Tarraco' => $this->buildSeatTarracoData(),
            ],
            'Renault' => [
                'Clio' => $this->buildRenaultClioData(),
                'Megane' => $this->buildRenaultMeganeData(),
                'Scenic' => $this->buildRenaultScenicData(),
            ],
            'Peugeot' => [
                '208' => $this->buildPeugeot208Data(),
                '308' => $this->buildPeugeot308Data(),
            ],
        ];

        return $this->vehicleDatabase;
    }

    /**
     * Golf comprehensive data
     */
    private function buildGolfData(): array
    {
        return [
            'name' => 'Golf',
            'description' => 'Volkswagen Golf is a compact car produced by the German manufacturer Volkswagen since 1974',
            'generations' => [
                [
                    'name' => 'Mk1',
                    'also_known_as' => 'Typ 17',
                    'years' => ['start' => 1974, 'end' => 1983],
                    'type_codes' => ['17'],
                    'platforms' => ['A1'],
                    'engines' => [
                        ['displacement' => '1.1', 'fuel_type' => 'Petrol', 'power_range' => [50, 70]],
                        ['displacement' => '1.3', 'fuel_type' => 'Petrol', 'power_range' => [55, 85]],
                        ['displacement' => '1.5', 'fuel_type' => 'Petrol', 'power_range' => [70, 110]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [75, 110]],
                        ['displacement' => '1.6', 'fuel_type' => 'Diesel', 'power_range' => [50, 54]],
                    ],
                    'trims' => ['C', 'CL', 'GL', 'GTI', 'Diesel', 'Cabriolet'],
                ],
                [
                    'name' => 'Mk2',
                    'also_known_as' => 'Typ 19E',
                    'years' => ['start' => 1983, 'end' => 1992],
                    'type_codes' => ['19E', '19'],
                    'platforms' => ['A2'],
                    'engines' => [
                        ['displacement' => '1.3', 'fuel_type' => 'Petrol', 'power_range' => [55, 60]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [75, 95]],
                        ['displacement' => '1.8', 'fuel_type' => 'Petrol', 'power_range' => [90, 139]],
                        ['displacement' => '2.0', 'fuel_type' => 'Petrol', 'power_range' => [136, 150]],
                        ['displacement' => '1.6', 'fuel_type' => 'Diesel', 'power_range' => [54, 80]],
                    ],
                    'trims' => ['C', 'CL', 'GL', 'GTI', 'GTI 16V', 'Rallye Golf', 'G60 Limited'],
                ],
                [
                    'name' => 'Mk3',
                    'also_known_as' => 'Typ 1H',
                    'years' => ['start' => 1991, 'end' => 2002],
                    'type_codes' => ['1H'],
                    'platforms' => ['A3'],
                    'engines' => [
                        ['displacement' => '1.4', 'fuel_type' => 'Petrol', 'power_range' => [60, 75]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [75, 100]],
                        ['displacement' => '1.8', 'fuel_type' => 'Petrol', 'power_range' => [90, 150]],
                        ['displacement' => '2.0', 'fuel_type' => 'Petrol', 'power_range' => [115, 150]],
                        ['displacement' => '2.8', 'fuel_type' => 'Petrol', 'power_range' => [174, 204]],
                        ['displacement' => '1.9', 'fuel_type' => 'Diesel', 'power_range' => [64, 110]],
                        ['displacement' => '1.9', 'fuel_type' => 'TDI', 'power_range' => [90, 110]],
                    ],
                    'trims' => ['CL', 'GL', 'GTI', 'VR6', 'Syncro', 'Variant', 'Cabriolet'],
                ],
                [
                    'name' => 'Mk4',
                    'also_known_as' => 'Typ 1J',
                    'years' => ['start' => 1997, 'end' => 2006],
                    'type_codes' => ['1J'],
                    'platforms' => ['A4'],
                    'engines' => [
                        ['displacement' => '1.4', 'fuel_type' => 'Petrol', 'power_range' => [75, 102]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [102, 115]],
                        ['displacement' => '1.8', 'fuel_type' => 'Petrol', 'power_range' => [125, 180]],
                        ['displacement' => '2.0', 'fuel_type' => 'Petrol', 'power_range' => [115, 200]],
                        ['displacement' => '2.8', 'fuel_type' => 'Petrol', 'power_range' => [204, 204]],
                        ['displacement' => '3.2', 'fuel_type' => 'Petrol', 'power_range' => [240, 250]],
                        ['displacement' => '1.9', 'fuel_type' => 'TDI', 'power_range' => [90, 150]],
                        ['displacement' => '1.9', 'fuel_type' => 'SDI', 'power_range' => [64, 68]],
                    ],
                    'trims' => ['Trendline', 'Comfortline', 'Highline', 'GTI', 'GTI 25th Anniversary', 'R32', '4motion', 'Variant'],
                ],
                [
                    'name' => 'Mk5',
                    'also_known_as' => 'Typ 1K',
                    'years' => ['start' => 2003, 'end' => 2009],
                    'type_codes' => ['1K', '1K5', '1K7'],
                    'platforms' => ['PQ35'],
                    'engines' => [
                        ['displacement' => '1.4', 'fuel_type' => 'Petrol', 'power_range' => [75, 122]],
                        ['displacement' => '1.4', 'fuel_type' => 'TSI', 'power_range' => [122, 170]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [102, 115]],
                        ['displacement' => '1.6', 'fuel_type' => 'FSI', 'power_range' => [115, 115]],
                        ['displacement' => '2.0', 'fuel_type' => 'FSI', 'power_range' => [150, 200]],
                        ['displacement' => '2.0', 'fuel_type' => 'TFSI', 'power_range' => [200, 230]],
                        ['displacement' => '3.2', 'fuel_type' => 'Petrol', 'power_range' => [247, 250]],
                        ['displacement' => '1.9', 'fuel_type' => 'TDI', 'power_range' => [105, 130]],
                        ['displacement' => '2.0', 'fuel_type' => 'TDI', 'power_range' => [136, 170]],
                    ],
                    'trims' => ['Trendline', 'Comfortline', 'Sportline', 'Highline', 'GTI', 'GTI Edition 30', 'R32', 'GT', 'GTD', '4motion'],
                ],
                [
                    'name' => 'Mk6',
                    'also_known_as' => 'Typ 5K',
                    'years' => ['start' => 2008, 'end' => 2013],
                    'type_codes' => ['5K1', '5K5'],
                    'platforms' => ['PQ35'],
                    'engines' => [
                        ['displacement' => '1.2', 'fuel_type' => 'TSI', 'power_range' => [85, 105]],
                        ['displacement' => '1.4', 'fuel_type' => 'TSI', 'power_range' => [122, 160]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [102, 102]],
                        ['displacement' => '2.0', 'fuel_type' => 'TSI', 'power_range' => [210, 220]],
                        ['displacement' => '1.6', 'fuel_type' => 'TDI', 'power_range' => [90, 105]],
                        ['displacement' => '2.0', 'fuel_type' => 'TDI', 'power_range' => [110, 184]],
                    ],
                    'trims' => ['Trendline', 'Comfortline', 'Highline', 'GTI', 'R', 'GTD', 'BlueMotion', '4motion'],
                ],
                [
                    'name' => 'Mk7',
                    'also_known_as' => 'Typ 5G',
                    'years' => ['start' => 2012, 'end' => 2019],
                    'type_codes' => ['5G', '5G1', 'AU'],
                    'platforms' => ['MQB'],
                    'engines' => [
                        ['displacement' => '1.2', 'fuel_type' => 'TSI', 'power_range' => [85, 110]],
                        ['displacement' => '1.4', 'fuel_type' => 'TSI', 'power_range' => [125, 150]],
                        ['displacement' => '1.5', 'fuel_type' => 'TSI', 'power_range' => [130, 150]],
                        ['displacement' => '2.0', 'fuel_type' => 'TSI', 'power_range' => [220, 310]],
                        ['displacement' => '1.6', 'fuel_type' => 'TDI', 'power_range' => [110, 120]],
                        ['displacement' => '2.0', 'fuel_type' => 'TDI', 'power_range' => [150, 240]],
                        ['displacement' => '1.4', 'fuel_type' => 'GTE', 'power_range' => [204, 204]],
                    ],
                    'trims' => ['Trendline', 'Comfortline', 'Highline', 'Alltrack', 'GTI', 'GTI Performance', 'GTI TCR', 'R', 'GTI Clubsport', 'GTE', 'GT', 'GTD', 'BlueMotion'],
                ],
                [
                    'name' => 'Mk8',
                    'also_known_as' => 'Typ CD',
                    'years' => ['start' => 2019, 'end' => 'present'],
                    'type_codes' => ['CD'],
                    'platforms' => ['MQB Evo'],
                    'engines' => [
                        ['displacement' => '1.5', 'fuel_type' => 'TSI', 'power_range' => [130, 150]],
                        ['displacement' => '2.0', 'fuel_type' => 'TSI', 'power_range' => [245, 320]],
                        ['displacement' => '2.0', 'fuel_type' => 'TDI', 'power_range' => [150, 200]],
                        ['displacement' => '1.4', 'fuel_type' => 'GTE', 'power_range' => [204, 245]],
                    ],
                    'trims' => ['Life', 'Style', 'R-Line', 'GTI', 'GTI Clubsport', 'R', 'GTE', 'Alltrack'],
                ],
            ],
            'common_trims' => ['Trendline', 'Comfortline', 'Highline', 'Life', 'Style', 'R-Line', 'GTI', 'R', 'GTE', 'GTD', 'BlueMotion', '4motion', 'Alltrack'],
            'common_engines' => [
                ['displacement' => '1.4', 'fuel_type' => 'TSI', 'generations' => ['Mk5', 'Mk6', 'Mk7', 'Mk8']],
                ['displacement' => '2.0', 'fuel_type' => 'TSI', 'generations' => ['Mk5', 'Mk6', 'Mk7', 'Mk8']],
                ['displacement' => '1.9', 'fuel_type' => 'TDI', 'generations' => ['Mk3', 'Mk4', 'Mk5']],
                ['displacement' => '2.0', 'fuel_type' => 'TDI', 'generations' => ['Mk4', 'Mk5', 'Mk6', 'Mk7', 'Mk8']],
                ['displacement' => '1.6', 'fuel_type' => 'TDI', 'generations' => ['Mk6', 'Mk7']],
            ],
        ];
    }

    /**
     * Corrado data (special validation example)
     */
    private function buildCorradoData(): array
    {
        return [
            'name' => 'Corrado',
            'description' => 'Sports compact coupe produced from 1988 to 1995',
            'generations' => [
                [
                    'name' => 'VR6',
                    'years' => ['start' => 1991, 'end' => 1995],
                    'type_codes' => ['53I'],
                    'engines' => [
                        ['displacement' => '2.8', 'fuel_type' => 'Petrol', 'power_range' => [174, 178]],
                        ['displacement' => '2.9', 'fuel_type' => 'Petrol', 'power_range' => [190, 190]],
                    ],
                    'trims' => ['VR6', 'VR6 Storm'],
                ],
                [
                    'name' => 'G60',
                    'years' => ['start' => 1988, 'end' => 1993],
                    'type_codes' => ['535'],
                    'engines' => [
                        ['displacement' => '1.8', 'fuel_type' => 'Petrol', 'power_range' => [158, 160]],
                    ],
                    'trims' => ['G60', 'G60 Supercharged'],
                ],
                [
                    'name' => '16V',
                    'years' => ['start' => 1990, 'end' => 1992],
                    'type_codes' => ['532'],
                    'engines' => [
                        ['displacement' => '2.0', 'fuel_type' => 'Petrol', 'power_range' => [136, 136]],
                    ],
                    'trims' => ['16V'],
                ],
            ],
            'validation_rules' => [
                'max_displacement' => 2.9,
                'min_displacement' => 1.8,
                'valid_fuel_types' => ['Petrol'],
                'invalid_combinations' => [
                    ['displacement' => '1.9', 'fuel_type' => 'TDI'],
                    ['displacement' => '1.9', 'fuel_type' => 'Diesel'],
                ],
            ],
            'special_notes' => 'Corrado never had TDI or diesel engines. Only petrol engines available.',
        ];
    }

    /**
     * Polo data
     */
    private function buildPoloData(): array
    {
        return [
            'name' => 'Polo',
            'description' => 'Supermini car produced since 1975',
            'generations' => [
                [
                    'name' => 'Mk1',
                    'years' => ['start' => 1975, 'end' => 1981],
                    'engines' => [
                        ['displacement' => '0.9', 'fuel_type' => 'Petrol', 'power_range' => [40, 50]],
                        ['displacement' => '1.1', 'fuel_type' => 'Petrol', 'power_range' => [50, 60]],
                        ['displacement' => '1.3', 'fuel_type' => 'Petrol', 'power_range' => [55, 60]],
                    ],
                    'trims' => ['L', 'LS', 'GL', 'GT'],
                ],
                [
                    'name' => 'Mk2',
                    'years' => ['start' => 1981, 'end' => 1994],
                    'engines' => [
                        ['displacement' => '1.0', 'fuel_type' => 'Petrol', 'power_range' => [40, 45]],
                        ['displacement' => '1.3', 'fuel_type' => 'Petrol', 'power_range' => [55, 75]],
                        ['displacement' => '1.4', 'fuel_type' => 'Petrol', 'power_range' => [60, 75]],
                        ['displacement' => '1.3', 'fuel_type' => 'Diesel', 'power_range' => [45, 48]],
                    ],
                    'trims' => ['Fox', 'CL', 'GL', 'GT G40', 'Polo Coupe'],
                ],
                [
                    'name' => 'Mk3',
                    'years' => ['start' => 1994, 'end' => 2002],
                    'engines' => [
                        ['displacement' => '1.0', 'fuel_type' => 'Petrol', 'power_range' => [50, 54]],
                        ['displacement' => '1.4', 'fuel_type' => 'Petrol', 'power_range' => [60, 100]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [75, 120]],
                        ['displacement' => '1.4', 'fuel_type' => 'TDI', 'power_range' => [75, 90]],
                        ['displacement' => '1.9', 'fuel_type' => 'TDI', 'power_range' => [90, 110]],
                    ],
                    'trims' => ['Classic', 'Comfortline', 'Highline', 'GTI', 'SDI', 'Fun'],
                ],
                [
                    'name' => 'Mk4',
                    'years' => ['start' => 2001, 'end' => 2009],
                    'engines' => [
                        ['displacement' => '1.2', 'fuel_type' => 'Petrol', 'power_range' => [55, 64]],
                        ['displacement' => '1.4', 'fuel_type' => 'Petrol', 'power_range' => [75, 86]],
                        ['displacement' => '1.4', 'fuel_type' => 'TSI', 'power_range' => [122, 180]],
                        ['displacement' => '1.9', 'fuel_type' => 'TDI', 'power_range' => [74, 130]],
                    ],
                    'trims' => ['Trendline', 'Comfortline', 'Sportline', 'GTI', 'Polo GTI Edition 30'],
                ],
                [
                    'name' => 'Mk5',
                    'years' => ['start' => 2009, 'end' => 2017],
                    'engines' => [
                        ['displacement' => '1.2', 'fuel_type' => 'TSI', 'power_range' => [85, 105]],
                        ['displacement' => '1.4', 'fuel_type' => 'TSI', 'power_range' => [85, 150]],
                        ['displacement' => '1.6', 'fuel_type' => 'TDI', 'power_range' => [75, 95]],
                        ['displacement' => '2.0', 'fuel_type' => 'TDI', 'power_range' => [143, 143]],
                    ],
                    'trims' => ['Trendline', 'Comfortline', 'Highline', 'BlueMotion', 'GTI', 'CrossPolo'],
                ],
                [
                    'name' => 'Mk6',
                    'years' => ['start' => 2017, 'end' => 'present'],
                    'engines' => [
                        ['displacement' => '1.0', 'fuel_type' => 'TSI', 'power_range' => [95, 115]],
                        ['displacement' => '1.5', 'fuel_type' => 'TSI', 'power_range' => [150, 150]],
                        ['displacement' => '2.0', 'fuel_type' => 'TSI', 'power_range' => [200, 200]],
                        ['displacement' => '1.6', 'fuel_type' => 'TDI', 'power_range' => [80, 95]],
                        ['displacement' => '2.0', 'fuel_type' => 'TDI', 'power_range' => [116, 150]],
                    ],
                    'trims' => ['Life', 'Style', 'R-Line', 'GTI', 'BlueGT'],
                ],
            ],
            'validation_rules' => [
                'max_displacement' => 2.0,
                'common_displacements' => ['1.0', '1.2', '1.4', '1.5', '1.6', '2.0'],
            ],
        ];
    }

    /**
     * Passat data
     */
    private function buildPassatData(): array
    {
        return [
            'name' => 'Passat',
            'description' => 'Large family car produced since 1973',
            'generations' => [
                [
                    'name' => 'B1',
                    'years' => ['start' => 1973, 'end' => 1980],
                    'engines' => [
                        ['displacement' => '1.3', 'fuel_type' => 'Petrol', 'power_range' => [55, 60]],
                        ['displacement' => '1.5', 'fuel_type' => 'Petrol', 'power_range' => [68, 85]],
                        ['displacement' => '1.6', 'fuel_type' => 'Diesel', 'power_range' => [50, 54]],
                    ],
                    'trims' => ['L', 'LS', 'GLS', 'TS'],
                ],
                [
                    'name' => 'B2',
                    'years' => ['start' => 1980, 'end' => 1988],
                    'engines' => [
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [75, 136]],
                        ['displacement' => '2.2', 'fuel_type' => 'Petrol', 'power_range' => [136, 136]],
                        ['displacement' => '1.9', 'fuel_type' => 'TDI', 'power_range' => [110, 110]],
                    ],
                    'trims' => ['CL', 'GL', 'Syncro', 'Variant'],
                ],
            ],
        ];
    }

    /**
     * Build other models with basic structure
     */
    private function buildBeetleData(): array
    {
        return [
            'name' => 'Beetle',
            'description' => 'Compact car, modern reinterpretation of the classic Beetle',
            'generations' => [
                [
                    'name' => 'New Beetle',
                    'years' => ['start' => 1997, 'end' => 2011],
                    'engines' => [
                        ['displacement' => '2.0', 'fuel_type' => 'Petrol', 'power_range' => [115, 150]],
                        ['displacement' => '1.9', 'fuel_type' => 'TDI', 'power_range' => [90, 105]],
                    ],
                    'trims' => ['Base', 'S', 'SE', 'Turbo S'],
                ],
                [
                    'name' => 'Beetle A5',
                    'years' => ['start' => 2011, 'end' => 2019],
                    'engines' => [
                        ['displacement' => '1.2', 'fuel_type' => 'TSI', 'power_range' => [105, 105]],
                        ['displacement' => '2.5', 'fuel_type' => 'Petrol', 'power_range' => [170, 170]],
                    ],
                    'trims' => ['Base', '2.5L', 'Turbo', 'Fender'],
                ],
            ],
        ];
    }

    private function buildTiguanData(): array
    {
        return [
            'name' => 'Tiguan',
            'description' => 'Compact crossover SUV produced since 2007',
            'generations' => [
                [
                    'name' => 'Mk1',
                    'years' => ['start' => 2007, 'end' => 2017],
                    'engines' => [
                        ['displacement' => '1.4', 'fuel_type' => 'TSI', 'power_range' => [122, 180]],
                        ['displacement' => '2.0', 'fuel_type' => 'TSI', 'power_range' => [180, 220]],
                        ['displacement' => '2.0', 'fuel_type' => 'TDI', 'power_range' => [110, 184]],
                    ],
                    'trims' => ['Trendline', 'Sport & Style', 'Track & Style', 'R-Line'],
                ],
                [
                    'name' => 'Mk2',
                    'years' => ['start' => 2017, 'end' => 'present'],
                    'engines' => [
                        ['displacement' => '1.5', 'fuel_type' => 'TSI', 'power_range' => [130, 150]],
                        ['displacement' => '2.0', 'fuel_type' => 'TSI', 'power_range' => [190, 320]],
                        ['displacement' => '2.0', 'fuel_type' => 'TDI', 'power_range' => [150, 200]],
                    ],
                    'trims' => ['Life', 'Elegance', 'R-Line', 'R'],
                ],
            ],
        ];
    }

    private function buildSciroccoData(): array
    {
        return [
            'name' => 'Scirocco',
            'description' => 'Sports coupe produced from 1974 to 1992 and 2008 to 2017',
            'generations' => [
                [
                    'name' => 'Mk1',
                    'years' => ['start' => 1974, 'end' => 1981],
                    'engines' => [
                        ['displacement' => '1.1', 'fuel_type' => 'Petrol', 'power_range' => [50, 70]],
                        ['displacement' => '1.5', 'fuel_type' => 'Petrol', 'power_range' => [70, 85]],
                    ],
                    'trims' => ['L', 'GL', 'TS', 'GTI'],
                ],
                [
                    'name' => 'Mk2',
                    'years' => ['start' => 2008, 'end' => 2017],
                    'engines' => [
                        ['displacement' => '1.4', 'fuel_type' => 'TSI', 'power_range' => [122, 160]],
                        ['displacement' => '2.0', 'fuel_type' => 'TSI', 'power_range' => [200, 280]],
                        ['displacement' => '2.0', 'fuel_type' => 'TDI', 'power_range' => [140, 184]],
                    ],
                    'trims' => ['Trendline', 'Sport', 'R-Line'],
                ],
            ],
        ];
    }

    private function buildJettaData(): array
    {
        return [
            'name' => 'Jetta',
            'description' => 'Compact sedan produced since 1979',
            'generations' => [
                [
                    'name' => 'Mk1',
                    'years' => ['start' => 1979, 'end' => 1984],
                    'engines' => [
                        ['displacement' => '1.1', 'fuel_type' => 'Petrol', 'power_range' => [48, 70]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [75, 110]],
                    ],
                    'trims' => ['L', 'GL', 'GLI', 'Diesel'],
                ],
                [
                    'name' => 'Mk7',
                    'years' => ['start' => 2018, 'end' => 'present'],
                    'engines' => [
                        ['displacement' => '1.4', 'fuel_type' => 'TSI', 'power_range' => [147, 150]],
                        ['displacement' => '2.0', 'fuel_type' => 'TSI', 'power_range' => [231, 231]],
                    ],
                    'trims' => ['S', 'SE', 'SEL', 'GLI'],
                ],
            ],
        ];
    }

    private function buildTouaregData(): array
    {
        return [
            'name' => 'Touareg',
            'description' => 'Mid-size luxury SUV produced since 2002',
            'generations' => [
                [
                    'name' => 'Mk1',
                    'years' => ['start' => 2002, 'end' => 2010],
                    'engines' => [
                        ['displacement' => '3.2', 'fuel_type' => 'Petrol', 'power_range' => [220, 241]],
                        ['displacement' => '5.0', 'fuel_type' => 'Petrol', 'power_range' => [306, 313]],
                        ['displacement' => '3.0', 'fuel_type' => 'TDI', 'power_range' => [225, 240]],
                    ],
                    'trims' => ['Base', 'Sport', 'Lux', 'R50'],
                ],
                [
                    'name' => 'Mk2',
                    'years' => ['start' => 2010, 'end' => 'present'],
                    'engines' => [
                        ['displacement' => '3.0', 'fuel_type' => 'TDI', 'power_range' => [242, 286]],
                        ['displacement' => '4.2', 'fuel_type' => 'TDI', 'power_range' => [340, 380]],
                    ],
                    'trims' => ['Base', 'Executive', 'R-Line'],
                ],
            ],
        ];
    }

    private function buildTouranData(): array
    {
        return [
            'name' => 'Touran',
            'description' => 'Compact MPV produced since 2003',
            'generations' => [
                [
                    'name' => 'Mk1',
                    'years' => ['start' => 2003, 'end' => 2015],
                    'engines' => [
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [102, 115]],
                        ['displacement' => '2.0', 'fuel_type' => 'TSI', 'power_range' => [170, 200]],
                        ['displacement' => '2.0', 'fuel_type' => 'TDI', 'power_range' => [110, 170]],
                    ],
                    'trims' => ['Trendline', 'Comfortline', 'Highline', 'R-Line', 'Cross'],
                ],
                [
                    'name' => 'Mk2',
                    'years' => ['start' => 2015, 'end' => 'present'],
                    'engines' => [
                        ['displacement' => '1.5', 'fuel_type' => 'TSI', 'power_range' => [130, 150]],
                        ['displacement' => '2.0', 'fuel_type' => 'TDI', 'power_range' => [150, 150]],
                    ],
                    'trims' => ['Life', 'Style', 'R-Line'],
                ],
            ],
        ];
    }

    private function buildSharanData(): array
    {
        return [
            'name' => 'Sharan',
            'description' => 'Large MPV produced since 1995',
            'generations' => [
                [
                    'name' => 'Mk1',
                    'years' => ['start' => 1995, 'end' => 2010],
                    'engines' => [
                        ['displacement' => '1.8', 'fuel_type' => 'Petrol', 'power_range' => [150, 150]],
                        ['displacement' => '2.0', 'fuel_type' => 'TDI', 'power_range' => [115, 140]],
                    ],
                    'trims' => ['S', 'SE', 'Carat'],
                ],
            ],
        ];
    }

    private function buildTRocData(): array
    {
        return [
            'name' => 'T-Roc',
            'description' => 'Subcompact crossover SUV produced since 2017',
            'generations' => [
                [
                    'name' => 'Mk1',
                    'years' => ['start' => 2017, 'end' => 'present'],
                    'engines' => [
                        ['displacement' => '1.5', 'fuel_type' => 'TSI', 'power_range' => [150, 150]],
                        ['displacement' => '2.0', 'fuel_type' => 'TSI', 'power_range' => [190, 300]],
                        ['displacement' => '2.0', 'fuel_type' => 'TDI', 'power_range' => [150, 190]],
                    ],
                    'trims' => ['Life', 'Style', 'R-Line', 'R'],
                ],
            ],
        ];
    }

    private function buildAtlasData(): array
    {
        return [
            'name' => 'Atlas',
            'description' => 'Mid-size crossover SUV produced since 2017',
            'generations' => [
                [
                    'name' => 'Mk1',
                    'years' => ['start' => 2017, 'end' => 'present'],
                    'engines' => [
                        ['displacement' => '2.0', 'fuel_type' => 'TSI', 'power_range' => [235, 276]],
                        ['displacement' => '3.6', 'fuel_type' => 'Petrol', 'power_range' => [276, 276]],
                    ],
                    'trims' => ['S', 'SE', 'SEL', 'SEL Premium'],
                ],
            ],
        ];
    }

    private function buildID3Data(): array
    {
        return [
            'name' => 'ID.3',
            'description' => 'Electric compact hatchback produced since 2020',
            'generations' => [
                [
                    'name' => 'Mk1',
                    'years' => ['start' => 2020, 'end' => 'present'],
                    'engines' => [
                        ['displacement' => 'Electric', 'fuel_type' => 'Electric', 'power_range' => [126, 204]],
                    ],
                    'trims' => ['Pure', 'Pro', 'Pro S', 'Pro Performance'],
                    'battery_sizes' => ['45 kWh', '58 kWh', '77 kWh'],
                ],
            ],
        ];
    }

    private function buildID4Data(): array
    {
        return [
            'name' => 'ID.4',
            'description' => 'Electric compact crossover SUV produced since 2020',
            'generations' => [
                [
                    'name' => 'Mk1',
                    'years' => ['start' => 2020, 'end' => 'present'],
                    'engines' => [
                        ['displacement' => 'Electric', 'fuel_type' => 'Electric', 'power_range' => [146, 299]],
                    ],
                    'trims' => ['Pure', 'Pro', 'Pro 4MOTION', 'GTX'],
                    'battery_sizes' => ['52 kWh', '77 kWh'],
                ],
            ],
        ];
    }

    /**
     * Seat Leon data
     */
    private function buildSeatLeonData(): array
    {
        return [
            'name' => 'Leon',
            'description' => 'Compact hatchback produced by Seat since 1998',
            'generations' => [
                [
                    'name' => 'Mk1',
                    'years' => ['start' => 1998, 'end' => 2005],
                    'engines' => [
                        ['displacement' => '1.8', 'fuel_type' => 'Petrol', 'power_range' => [150, 180]],
                        ['displacement' => '2.0', 'fuel_type' => 'Petrol', 'power_range' => [115, 225]],
                        ['displacement' => '1.9', 'fuel_type' => 'TDI', 'power_range' => [90, 130]],
                    ],
                    'trims' => ['S', 'SE', 'Reference', 'Sport', 'Cupra', 'FR', 'GTI'],
                ],
                [
                    'name' => 'Mk2',
                    'years' => ['start' => 2005, 'end' => 2012],
                    'engines' => [
                        ['displacement' => '1.2', 'fuel_type' => 'TSI', 'power_range' => [86, 105]],
                        ['displacement' => '1.4', 'fuel_type' => 'TSI', 'power_range' => [122, 160]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [102, 102]],
                        ['displacement' => '2.0', 'fuel_type' => 'TFSI', 'power_range' => [200, 240]],
                        ['displacement' => '1.6', 'fuel_type' => 'TDI', 'power_range' => [90, 105]],
                        ['displacement' => '2.0', 'fuel_type' => 'TDI', 'power_range' => [140, 170]],
                    ],
                    'trims' => ['S', 'SE', 'SE Dynamic', 'Reference', 'Sport', 'Cupra', 'FR', 'GTI'],
                ],
                [
                    'name' => 'Mk3',
                    'years' => ['start' => 2012, 'end' => 2020],
                    'engines' => [
                        ['displacement' => '1.2', 'fuel_type' => 'TSI', 'power_range' => [86, 105]],
                        ['displacement' => '1.4', 'fuel_type' => 'TSI', 'power_range' => [122, 150]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [105, 120]],
                        ['displacement' => '2.0', 'fuel_type' => 'TFSI', 'power_range' => [220, 300]],
                        ['displacement' => '1.6', 'fuel_type' => 'TDI', 'power_range' => [90, 105]],
                        ['displacement' => '2.0', 'fuel_type' => 'TDI', 'power_range' => [150, 190]],
                    ],
                    'trims' => ['S', 'SE', 'SE Technology', 'Reference', 'Style', 'FR', 'Cupra', 'GTI'],
                ],
                [
                    'name' => 'Mk4',
                    'years' => ['start' => 2020, 'end' => 'present'],
                    'engines' => [
                        ['displacement' => '1.0', 'fuel_type' => 'TSI', 'power_range' => [95, 115]],
                        ['displacement' => '1.5', 'fuel_type' => 'TSI', 'power_range' => [130, 150]],
                        ['displacement' => '2.0', 'fuel_type' => 'TSI', 'power_range' => [300, 310]],
                        ['displacement' => '2.0', 'fuel_type' => 'TDI', 'power_range' => [115, 150]],
                    ],
                    'trims' => ['S', 'SE', 'SE Dynamic', 'Reference', 'Style', 'FR', 'Cupra', 'GTI'],
                ],
            ],
        ];
    }

    /**
     * Seat Ibiza data
     */
    private function buildSeatIbizaData(): array
    {
        return [
            'name' => 'Ibiza',
            'description' => 'Supermini car produced by Seat since 1984',
            'generations' => [
                [
                    'name' => 'Mk1',
                    'years' => ['start' => 1984, 'end' => 1993],
                    'engines' => [
                        ['displacement' => '1.0', 'fuel_type' => 'Petrol', 'power_range' => [45, 50]],
                        ['displacement' => '1.3', 'fuel_type' => 'Petrol', 'power_range' => [55, 75]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [75, 110]],
                    ],
                    'trims' => ['L', 'GL', 'GTI', 'Sport'],
                ],
                [
                    'name' => 'Mk2',
                    'years' => ['start' => 1993, 'end' => 2002],
                    'engines' => [
                        ['displacement' => '1.0', 'fuel_type' => 'Petrol', 'power_range' => [50, 60]],
                        ['displacement' => '1.3', 'fuel_type' => 'Petrol', 'power_range' => [55, 75]],
                        ['displacement' => '1.8', 'fuel_type' => 'Petrol', 'power_range' => [115, 150]],
                        ['displacement' => '1.9', 'fuel_type' => 'SDI', 'power_range' => [64, 64]],
                        ['displacement' => '1.9', 'fuel_type' => 'TDI', 'power_range' => [90, 105]],
                    ],
                    'trims' => ['S', 'SE', 'Sport', 'GTI', 'Cupra', 'FR'],
                ],
                [
                    'name' => 'Mk3',
                    'years' => ['start' => 2002, 'end' => 2008],
                    'engines' => [
                        ['displacement' => '1.2', 'fuel_type' => 'Petrol', 'power_range' => [55, 64]],
                        ['displacement' => '1.4', 'fuel_type' => 'Petrol', 'power_range' => [75, 100]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [102, 115]],
                        ['displacement' => '1.9', 'fuel_type' => 'TDI', 'power_range' => [90, 105]],
                    ],
                    'trims' => ['S', 'SE', 'Sport', 'GTI', 'FR', 'Stella'],
                ],
                [
                    'name' => 'Mk4',
                    'years' => ['start' => 2008, 'end' => 2017],
                    'engines' => [
                        ['displacement' => '1.2', 'fuel_type' => 'TSI', 'power_range' => [86, 105]],
                        ['displacement' => '1.4', 'fuel_type' => 'TSI', 'power_range' => [122, 160]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [105, 120]],
                        ['displacement' => '1.6', 'fuel_type' => 'TDI', 'power_range' => [90, 105]],
                    ],
                    'trims' => ['S', 'SE', 'SE Dynamic', 'Reference', 'Style', 'FR', 'Cupra', 'GTI'],
                ],
                [
                    'name' => 'Mk5',
                    'years' => ['start' => 2017, 'end' => 'present'],
                    'engines' => [
                        ['displacement' => '1.0', 'fuel_type' => 'TSI', 'power_range' => [95, 115]],
                        ['displacement' => '1.5', 'fuel_type' => 'TSI', 'power_range' => [130, 150]],
                        ['displacement' => '1.6', 'fuel_type' => 'TDI', 'power_range' => [95, 115]],
                    ],
                    'trims' => ['S', 'SE', 'SE Dynamic', 'Reference', 'Style', 'FR', 'Cupra', 'GTI'],
                ],
            ],
        ];
    }

    /**
     * Seat Toledo data
     */
    private function buildSeatToledoData(): array
    {
        return [
            'name' => 'Toledo',
            'description' => 'Compact sedan/hatchback produced by Seat from 1991 to 2020',
            'generations' => [
                [
                    'name' => 'Mk1',
                    'years' => ['start' => 1991, 'end' => 1999],
                    'engines' => [
                        ['displacement' => '1.8', 'fuel_type' => 'Petrol', 'power_range' => [115, 150]],
                        ['displacement' => '2.0', 'fuel_type' => 'Petrol', 'power_range' => [115, 136]],
                        ['displacement' => '1.9', 'fuel_type' => 'SDI', 'power_range' => [64, 64]],
                        ['displacement' => '1.9', 'fuel_type' => 'TDI', 'power_range' => [90, 110]],
                    ],
                    'trims' => ['L', 'GL', 'GTI', 'Cupra', 'Sport'],
                ],
                [
                    'name' => 'Mk2',
                    'years' => ['start' => 1999, 'end' => 2004],
                    'engines' => [
                        ['displacement' => '1.8', 'fuel_type' => 'Petrol', 'power_range' => [115, 180]],
                        ['displacement' => '2.0', 'fuel_type' => 'Petrol', 'power_range' => [115, 150]],
                        ['displacement' => '1.9', 'fuel_type' => 'TDI', 'power_range' => [90, 130]],
                    ],
                    'trims' => ['S', 'SE', 'Sport', 'GTI', 'FR', 'Cupra'],
                ],
                [
                    'name' => 'Mk3',
                    'years' => ['start' => 2004, 'end' => 2020],
                    'engines' => [
                        ['displacement' => '1.2', 'fuel_type' => 'TSI', 'power_range' => [86, 105]],
                        ['displacement' => '1.4', 'fuel_type' => 'TSI', 'power_range' => [122, 160]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [102, 105]],
                        ['displacement' => '2.0', 'fuel_type' => 'TFSI', 'power_range' => [200, 240]],
                        ['displacement' => '1.6', 'fuel_type' => 'TDI', 'power_range' => [90, 105]],
                        ['displacement' => '2.0', 'fuel_type' => 'TDI', 'power_range' => [140, 170]],
                    ],
                    'trims' => ['S', 'SE', 'SE Dynamic', 'Reference', 'Style', 'FR', 'Cupra'],
                ],
            ],
        ];
    }

    /**
     * Seat Arona data
     */
    private function buildSeatAronaData(): array
    {
        return [
            'name' => 'Arona',
            'description' => 'Subcompact crossover SUV produced by Seat since 2017',
            'generations' => [
                [
                    'name' => 'Mk1',
                    'years' => ['start' => 2017, 'end' => 'present'],
                    'engines' => [
                        ['displacement' => '1.0', 'fuel_type' => 'TSI', 'power_range' => [95, 115]],
                        ['displacement' => '1.5', 'fuel_type' => 'TSI', 'power_range' => [130, 150]],
                        ['displacement' => '1.6', 'fuel_type' => 'TDI', 'power_range' => [95, 115]],
                    ],
                    'trims' => ['S', 'SE', 'SE Dynamic', 'Reference', 'Style', 'FR'],
                ],
            ],
        ];
    }

    /**
     * Seat Ateca data
     */
    private function buildSeatAtecaData(): array
    {
        return [
            'name' => 'Ateca',
            'description' => 'Compact crossover SUV produced by Seat since 2016',
            'generations' => [
                [
                    'name' => 'Mk1',
                    'years' => ['start' => 2016, 'end' => 'present'],
                    'engines' => [
                        ['displacement' => '1.0', 'fuel_type' => 'TSI', 'power_range' => [115, 115]],
                        ['displacement' => '1.5', 'fuel_type' => 'TSI', 'power_range' => [130, 150]],
                        ['displacement' => '2.0', 'fuel_type' => 'TFSI', 'power_range' => [190, 300]],
                        ['displacement' => '2.0', 'fuel_type' => 'TDI', 'power_range' => [150, 190]],
                    ],
                    'trims' => ['S', 'SE', 'SE Dynamic', 'Reference', 'Style', 'FR', 'Cupra'],
                ],
            ],
        ];
    }

    /**
     * Seat Tarraco data
     */
    private function buildSeatTarracoData(): array
    {
        return [
            'name' => 'Tarraco',
            'description' => 'Mid-size crossover SUV produced by Seat since 2018',
            'generations' => [
                [
                    'name' => 'Mk1',
                    'years' => ['start' => 2018, 'end' => 'present'],
                    'engines' => [
                        ['displacement' => '2.0', 'fuel_type' => 'TFSI', 'power_range' => [190, 340]],
                        ['displacement' => '2.0', 'fuel_type' => 'TDI', 'power_range' => [150, 190]],
                    ],
                    'trims' => ['S', 'SE', 'SE Dynamic', 'Reference', 'Style', 'FR', 'Cupra'],
                ],
            ],
        ];
    }

    /**
     * Renault Clio data
     */
    private function buildRenaultClioData(): array
    {
        return [
            'name' => 'Clio',
            'description' => 'Supermini car produced by Renault since 1992',
            'generations' => [
                [
                    'name' => 'Mk1',
                    'years' => ['start' => 1992, 'end' => 2000],
                    'engines' => [
                        ['displacement' => '1.2', 'fuel_type' => 'Petrol', 'power_range' => [60, 75]],
                        ['displacement' => '1.4', 'fuel_type' => 'Petrol', 'power_range' => [75, 90]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [110, 110]],
                        ['displacement' => '1.9', 'fuel_type' => 'Diesel', 'power_range' => [60, 60]],
                    ],
                    'trims' => ['Base', 'RT', 'Baccara', 'Williams', 'Sport'],
                ],
                [
                    'name' => 'Mk2',
                    'years' => ['start' => 2000, 'end' => 2005],
                    'engines' => [
                        ['displacement' => '1.2', 'fuel_type' => 'Petrol', 'power_range' => [60, 75]],
                        ['displacement' => '1.4', 'fuel_type' => 'Petrol', 'power_range' => [75, 110]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [110, 130]],
                        ['displacement' => '1.5', 'fuel_type' => 'Diesel', 'power_range' => [60, 80]],
                    ],
                    'trims' => ['Base', 'RT', 'Initiale', 'Sport', 'Cup', 'Williams'],
                ],
                [
                    'name' => 'Mk3',
                    'years' => ['start' => 2005, 'end' => 2012],
                    'engines' => [
                        ['displacement' => '1.2', 'fuel_type' => 'Petrol', 'power_range' => [60, 75]],
                        ['displacement' => '1.4', 'fuel_type' => 'Petrol', 'power_range' => [75, 110]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [110, 130]],
                        ['displacement' => '1.5', 'fuel_type' => 'Diesel', 'power_range' => [80, 110]],
                    ],
                    'trims' => ['Base', 'RT', 'Initiale', 'Sport', 'Cup', 'RS'],
                ],
                [
                    'name' => 'Mk4',
                    'years' => ['start' => 2012, 'end' => 2019],
                    'engines' => [
                        ['displacement' => '1.2', 'fuel_type' => 'Petrol', 'power_range' => [60, 75]],
                        ['displacement' => '1.4', 'fuel_type' => 'Petrol', 'power_range' => [75, 110]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [110, 160]],
                        ['displacement' => '1.5', 'fuel_type' => 'Diesel', 'power_range' => [80, 110]],
                    ],
                    'trims' => ['Base', 'Expression', 'Initiale', 'Sport', 'Cup', 'RS'],
                ],
                [
                    'name' => 'Mk5',
                    'years' => ['start' => 2019, 'end' => 'present'],
                    'engines' => [
                        ['displacement' => '1.0', 'fuel_type' => 'Petrol', 'power_range' => [65, 75]],
                        ['displacement' => '1.3', 'fuel_type' => 'Petrol', 'power_range' => [95, 100]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [130, 130]],
                        ['displacement' => '1.5', 'fuel_type' => 'Diesel', 'power_range' => [80, 115]],
                    ],
                    'trims' => ['Base', 'Expression', 'Zen', 'Intens', 'Sport', 'RS', 'E-Tech'],
                ],
            ],
        ];
    }

    /**
     * Renault Megane data
     */
    private function buildRenaultMeganeData(): array
    {
        return [
            'name' => 'Megane',
            'description' => 'Compact car produced by Renault since 1995',
            'generations' => [
                [
                    'name' => 'Mk1',
                    'years' => ['start' => 1995, 'end' => 2002],
                    'engines' => [
                        ['displacement' => '1.4', 'fuel_type' => 'Petrol', 'power_range' => [75, 90]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [110, 130]],
                        ['displacement' => '1.8', 'fuel_type' => 'Petrol', 'power_range' => [130, 150]],
                        ['displacement' => '1.9', 'fuel_type' => 'Diesel', 'power_range' => [90, 110]],
                    ],
                    'trims' => ['Base', 'RT', 'Initiale', 'Sport', 'Cup'],
                ],
                [
                    'name' => 'Mk2',
                    'years' => ['start' => 2002, 'end' => 2009],
                    'engines' => [
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [110, 130]],
                        ['displacement' => '1.8', 'fuel_type' => 'Petrol', 'power_range' => [130, 180]],
                        ['displacement' => '2.0', 'fuel_type' => 'Petrol', 'power_range' => [160, 225]],
                        ['displacement' => '1.5', 'fuel_type' => 'Diesel', 'power_range' => [80, 110]],
                        ['displacement' => '1.9', 'fuel_type' => 'Diesel', 'power_range' => [110, 130]],
                    ],
                    'trims' => ['Base', 'RT', 'Initiale', 'Sport', 'Cup', 'RS', 'GTT'],
                ],
                [
                    'name' => 'Mk3',
                    'years' => ['start' => 2009, 'end' => 2016],
                    'engines' => [
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [110, 130]],
                        ['displacement' => '1.8', 'fuel_type' => 'Petrol', 'power_range' => [130, 200]],
                        ['displacement' => '2.0', 'fuel_type' => 'Petrol', 'power_range' => [160, 250]],
                        ['displacement' => '1.5', 'fuel_type' => 'Diesel', 'power_range' => [110, 115]],
                        ['displacement' => '1.6', 'fuel_type' => 'Diesel', 'power_range' => [110, 130]],
                    ],
                    'trims' => ['Base', 'RT', 'Initiale', 'Sport', 'Cup', 'RS', 'GT'],
                ],
                [
                    'name' => 'Mk4',
                    'years' => ['start' => 2016, 'end' => 'present'],
                    'engines' => [
                        ['displacement' => '1.3', 'fuel_type' => 'Petrol', 'power_range' => [95, 100]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [130, 200]],
                        ['displacement' => '1.5', 'fuel_type' => 'Diesel', 'power_range' => [110, 115]],
                        ['displacement' => '1.6', 'fuel_type' => 'Diesel', 'power_range' => [110, 120]],
                    ],
                    'trims' => ['Base', 'Expression', 'Zen', 'Intens', 'Sport', 'RS', 'E-Tech'],
                ],
            ],
        ];
    }

    /**
     * Renault Scenic data
     */
    private function buildRenaultScenicData(): array
    {
        return [
            'name' => 'Scenic',
            'description' => 'Compact MPV produced by Renault since 1996',
            'generations' => [
                [
                    'name' => 'Mk1',
                    'years' => ['start' => 1996, 'end' => 2003],
                    'engines' => [
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [110, 110]],
                        ['displacement' => '1.9', 'fuel_type' => 'Diesel', 'power_range' => [90, 110]],
                    ],
                    'trims' => ['Base', 'RT', 'Initiale'],
                ],
                [
                    'name' => 'Mk2',
                    'years' => ['start' => 2003, 'end' => 2009],
                    'engines' => [
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [110, 130]],
                        ['displacement' => '1.9', 'fuel_type' => 'Diesel', 'power_range' => [90, 130]],
                        ['displacement' => '2.0', 'fuel_type' => 'Petrol', 'power_range' => [130, 160]],
                    ],
                    'trims' => ['Base', 'RT', 'Initiale', 'Sport', 'Tech'],
                ],
                [
                    'name' => 'Mk3',
                    'years' => ['start' => 2009, 'end' => 2019],
                    'engines' => [
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [110, 130]],
                        ['displacement' => '1.9', 'fuel_type' => 'Diesel', 'power_range' => [110, 130]],
                        ['displacement' => '2.0', 'fuel_type' => 'Petrol', 'power_range' => [160, 200]],
                    ],
                    'trims' => ['Base', 'Expression', 'Initiale', 'Sport', 'Tech', 'GT'],
                ],
                [
                    'name' => 'Mk4',
                    'years' => ['start' => 2019, 'end' => 'present'],
                    'engines' => [
                        ['displacement' => '1.3', 'fuel_type' => 'Petrol', 'power_range' => [95, 100]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [130, 180]],
                        ['displacement' => '1.5', 'fuel_type' => 'Diesel', 'power_range' => [110, 115]],
                    ],
                    'trims' => ['Base', 'Expression', 'Zen', 'Intens', 'Sport', 'GT', 'E-Tech'],
                ],
            ],
        ];
    }

    /**
     * Peugeot 208 data
     */
    private function buildPeugeot208Data(): array
    {
        return [
            'name' => '208',
            'description' => 'Supermini car produced by Peugeot since 2012',
            'generations' => [
                [
                    'name' => 'Mk1',
                    'years' => ['start' => 2012, 'end' => 2021],
                    'engines' => [
                        ['displacement' => '1.0', 'fuel_type' => 'Petrol', 'power_range' => [65, 68]],
                        ['displacement' => '1.2', 'fuel_type' => 'Petrol', 'power_range' => [70, 115]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [115, 120]],
                        ['displacement' => '1.4', 'fuel_type' => 'Diesel', 'power_range' => [60, 68]],
                        ['displacement' => '1.6', 'fuel_type' => 'Diesel', 'power_range' => [90, 115]],
                    ],
                    'trims' => ['Base', 'Active', 'Allure', 'GT', 'GTI'],
                ],
                [
                    'name' => 'Mk2',
                    'years' => ['start' => 2021, 'end' => 'present'],
                    'engines' => [
                        ['displacement' => '1.2', 'fuel_type' => 'Petrol', 'power_range' => [95, 130]],
                        ['displacement' => '1.5', 'fuel_type' => 'Petrol', 'power_range' => [130, 130]],
                        ['displacement' => '1.5', 'fuel_type' => 'Diesel', 'power_range' => [100, 130]],
                    ],
                    'trims' => ['Base', 'Active', 'Allure', 'GT', 'GTI', 'Hybrid'],
                ],
            ],
        ];
    }

    /**
     * Peugeot 308 data
     */
    private function buildPeugeot308Data(): array
    {
        return [
            'name' => '308',
            'description' => 'Compact car produced by Peugeot since 2007',
            'generations' => [
                [
                    'name' => 'Mk1',
                    'years' => ['start' => 2007, 'end' => 2013],
                    'engines' => [
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [110, 120]],
                        ['displacement' => '1.6', 'fuel_type' => 'Diesel', 'power_range' => [90, 115]],
                        ['displacement' => '2.0', 'fuel_type' => 'Diesel', 'power_range' => [130, 165]],
                    ],
                    'trims' => ['Base', 'Active', 'Allure', 'Feline', 'GT', 'GTI'],
                ],
                [
                    'name' => 'Mk2',
                    'years' => ['start' => 2013, 'end' => 2021],
                    'engines' => [
                        ['displacement' => '1.2', 'fuel_type' => 'Petrol', 'power_range' => [95, 120]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [120, 165]],
                        ['displacement' => '1.6', 'fuel_type' => 'Diesel', 'power_range' => [90, 120]],
                        ['displacement' => '2.0', 'fuel_type' => 'Diesel', 'power_range' => [150, 180]],
                    ],
                    'trims' => ['Base', 'Active', 'Allure', 'Feline', 'GT', 'GTI', 'Hybrid'],
                ],
                [
                    'name' => 'Mk3',
                    'years' => ['start' => 2021, 'end' => 'present'],
                    'engines' => [
                        ['displacement' => '1.2', 'fuel_type' => 'Petrol', 'power_range' => [95, 130]],
                        ['displacement' => '1.6', 'fuel_type' => 'Petrol', 'power_range' => [130, 180]],
                        ['displacement' => '1.5', 'fuel_type' => 'Diesel', 'power_range' => [100, 130]],
                        ['displacement' => '1.6', 'fuel_type' => 'Hybrid', 'power_range' => [110, 110]],
                    ],
                    'trims' => ['Base', 'Active', 'Allure', 'Feline', 'GT', 'GTI', 'Hybrid'],
                ],
            ],
        ];
    }

    /**
     * Save database to brand-specific JS files
     */
    public function saveDatabase(): void
    {
        $directory = database_path('json');

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        foreach ($this->vehicleDatabase as $brand => $models) {
            $brandFile = $directory . '/' . strtolower($brand) . '.js';
            $data = [$brand => $models];
            file_put_contents($brandFile, 'export default ' . json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . ';');
        }
    }

    /**
     * Get comprehensive database from brand-specific JS files
     */
    public function getDatabase(): array
    {
        if (empty($this->vehicleDatabase)) {
            $this->vehicleDatabase = $this->loadBrandFiles();
        }

        return $this->vehicleDatabase;
    }

    /**
     * Load all brand files from database/json/*.js
     */
    private function loadBrandFiles(): array
    {
        $db = [];
        $jsonDir = database_path('json');

        foreach (glob($jsonDir . '/*.js') as $file) {
            $content = file_get_contents($file);
            if (preg_match('/export default\s*(\{.*\});/s', $content, $matches)) {
                $brandData = json_decode($matches[1], true);
                $db = array_merge($db, $brandData);
            }
        }

        return $db;
    }

    /**
     * Search engines by model and generation across all brands
     */
    public function searchEngines(string $model, string $generation): array
    {
        $db = $this->getDatabase();

        foreach ($db as $brand => $models) {
            if (!isset($models[$model])) {
                continue;
            }

            $modelData = $models[$model];

            foreach ($modelData['generations'] as $gen) {
                if (in_array($generation, [$gen['name'], $gen['also_known_as'] ?? null], true)) {
                    return $gen['engines'] ?? [];
                }
            }
        }

        return [];
    }

    /**
     * Get trim levels for model and generation across all brands
     */
    public function getTrims(string $model, string $generation): array
    {
        $db = $this->getDatabase();

        foreach ($db as $brand => $models) {
            if (!isset($models[$model])) {
                continue;
            }

            $modelData = $models[$model];

            foreach ($modelData['generations'] as $gen) {
                if (in_array($generation, [$gen['name'], $gen['also_known_as'] ?? null], true)) {
                    return $gen['trims'] ?? [];
                }
            }
        }

        return [];
    }

    /**
     * Validate engine data for model
     */
    public function validateEngine(string $model, string $displacement, string $fuelType): bool
    {
        $db = $this->getDatabase();

        if (!isset($db['Volkswagen'][$model])) {
            return false;
        }

        $modelData = $db['Volkswagen'][$model];

        if (isset($modelData['validation_rules'])) {
            $rules = $modelData['validation_rules'];

            // Check displacement limits
            if (isset($rules['max_displacement']) && (float)$displacement > $rules['max_displacement']) {
                return false;
            }

            if (isset($rules['min_displacement']) && (float)$displacement < $rules['min_displacement']) {
                return false;
            }

            // Check invalid combinations
            if (isset($rules['invalid_combinations'])) {
                foreach ($rules['invalid_combinations'] as $combo) {
                    if ($combo['displacement'] === $displacement && $combo['fuel_type'] === $fuelType) {
                        return false;
                    }
                }
            }
        }

        return true;
    }

    /**
     * Get type codes for model and generation across all brands
     */
    public function getTypeCodes(string $model, string $generation): array
    {
        $db = $this->getDatabase();

        foreach ($db as $brand => $models) {
            if (!isset($models[$model])) {
                continue;
            }

            $modelData = $models[$model];

            foreach ($modelData['generations'] as $gen) {
                if (in_array($generation, [$gen['name'], $gen['also_known_as'] ?? null], true)) {
                    return $gen['type_codes'] ?? [];
                }
            }
        }

        return [];
    }

    /**
     * Get model data including manuals and maintenance
     */
    public function getModelData(string $brand, string $model): array
    {
        $db = $this->getDatabase();
        $manuals = $this->getManualsData($brand, $model);

        if (!isset($db[$brand][$model])) {
            return [];
        }

        return array_merge($db[$brand][$model], $manuals);
    }

    /**
     * Load manuals data from JSON files
     */
    private function getManualsData(string $brand, string $model): array
    {
        $manualsDir = database_path('json/manuals');
        $brandFile = $manualsDir . '/' . strtolower(str_replace(' ', '_', $brand)) . '_manuals.json';

        if (!file_exists($brandFile)) {
            return [];
        }

        $content = file_get_contents($brandFile);
        $data = json_decode($content, true);

        return $data[$model] ?? [];
    }
}
