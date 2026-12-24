import fs from 'fs';

// Datos detallados para marcas restantes
const brandData = {
    'Opel': {
        'Corsa': {
            description: 'Opel Corsa is a compact car produced by Opel since 1982',
            generations: [
                {
                    name: 'C',
                    years: { start: 2000, end: 2006 },
                    type_codes: ['C'],
                    platforms: ['C'],
                    engines: [
                        { displacement: '1.2', fuel_type: 'Petrol', power_range: [80, 100], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [130, 140, 150], consumption: { urban: [6, 6.5, 7], extra_urban: [4.5, 5, 5.5], combined: [5, 5.5, 6] }, eco_label: ['C', 'D'], euro_standard: 'EURO 3', features: ['ABS', 'Power Steering', 'Climate Control', 'Electric Windows'], safety: ['Driver Airbag', 'Passenger Airbag', 'Side Airbags'], dimensions: { length: 4025, width: 1725, height: 1455, wheelbase: 2570 } },
                        { displacement: '1.4', fuel_type: 'Petrol', power_range: [100, 125], torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [145, 155, 165], consumption: { urban: [6.5, 7, 7.5], extra_urban: [5, 5.5, 6], combined: [5.5, 6, 6.5] }, eco_label: ['D', 'E'], euro_standard: 'EURO 4', features: ['ABS', 'ESP', 'Climate Control', 'Leather Seats'], safety: ['6 Airbags', 'ESP', 'Traction Control'], dimensions: { length: 4025, width: 1725, height: 1455, wheelbase: 2570 } }
                    ],
                    trims: ['1.2', '1.4', '1.6', '1.8', 'Active', 'Club', 'Sri']
                }
            ]
        }
    },
    'Skoda': {
        'Octavia': {
            description: 'Skoda Octavia is a compact car produced by Skoda since 1996',
            generations: [
                {
                    name: '1U',
                    years: { start: 1996, end: 2004 },
                    type_codes: ['1U'],
                    platforms: ['A4'],
                    engines: [
                        { displacement: '1.6', fuel_type: 'Petrol', power_range: [100, 125], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [140, 150, 160], consumption: { urban: [6.5, 7, 7.5], extra_urban: [4.5, 5, 5.5], combined: [5.5, 6, 6.5] }, eco_label: ['C', 'D'], euro_standard: 'EURO 3', features: ['ABS', 'ESP', 'Climate Control', 'Electric Windows'], safety: ['Driver Airbag', 'Passenger Airbag', 'Side Airbags'], dimensions: { length: 4375, width: 1750, height: 1485, wheelbase: 2620 } },
                        { displacement: '1.9', fuel_type: 'TDI', power_range: [90, 130], torque: [250, 280, 310], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [125, 135, 145], consumption: { urban: [5.5, 6, 6.5], extra_urban: [4, 4.5, 5], combined: [4.8, 5.2, 5.6] }, eco_label: ['B', 'C'], euro_standard: 'EURO 4', features: ['ABS', 'ESP', 'Climate Control', 'Navigation', 'Diesel Particulate Filter'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Diesel Particulate Filter'], dimensions: { length: 4375, width: 1750, height: 1485, wheelbase: 2620 } }
                    ],
                    trims: ['1.6', '1.8', '1.9 TDI', '1.9 TDI PD', 'Ambiente', 'Comfort', 'Style', 'Sport']
                }
            ]
        }
    },
    'Subaru': {
        'Impreza': {
            description: 'Subaru Impreza is a compact car produced by Subaru since 1992',
            generations: [
                {
                    name: 'GD',
                    years: { start: 1998, end: 2007 },
                    type_codes: ['GD'],
                    platforms: ['GC'],
                    engines: [
                        { displacement: '2.0', fuel_type: 'Petrol', power_range: [150, 170], torque: [250, 280, 310], transmission: ['manual', 'automatic'], drive_type: ['awd'], emissions: [165, 175, 185], consumption: { urban: [9, 9.5, 10], extra_urban: [7, 7.5, 8], combined: [8, 8.5, 9] }, eco_label: ['D', 'E'], euro_standard: 'EURO 4', features: ['Symmetrical AWD', 'Anti-roll Bars', 'Climate Control', 'Leather Seats'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Hill Descent Control'], dimensions: { length: 4495, width: 1765, height: 1475, wheelbase: 2525 } },
                        { displacement: '2.5', fuel_type: 'Petrol', power_range: [175, 200], torque: [300, 350, 400], transmission: ['manual', 'automatic'], drive_type: ['awd'], emissions: [185, 195, 205], consumption: { urban: [10, 10.5, 11], extra_urban: [8, 8.5, 9], combined: [9, 9.5, 10] }, eco_label: ['E', 'F'], euro_standard: 'EURO 4', features: ['Symmetrical AWD', 'Anti-roll Bars', 'Climate Control', 'Leather Seats', 'Sports Mode'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Hill Descent Control', 'Stability Control'], dimensions: { length: 4495, width: 1765, height: 1475, wheelbase: 2525 } }
                    ],
                    trims: ['2.0', '2.5', '2.0 WRX', '2.5 WRX', '2.0 GT', '2.5 GT', 'WRX STI']
                }
            ]
        }
    },
    'Volvo': {
        'XC60': {
            description: 'Volvo XC60 is a compact luxury crossover SUV produced by Volvo since 2008',
            generations: [
                {
                    name: '208',
                    years: { start: 2008, end: 2017 },
                    type_codes: ['208'],
                    platforms: ['S60'],
                    engines: [
                        { displacement: '3.0', fuel_type: 'Petrol', power_range: [306, 320], torque: [350, 400, 450], transmission: ['automatic'], drive_type: ['fwd', 'awd'], emissions: [210, 220, 230], consumption: { urban: [10, 10.5, 11], extra_urban: [7.5, 8, 8.5], combined: [9, 9.5, 10] }, eco_label: ['F', 'G'], euro_standard: 'EURO 5', features: ['I-SEP', 'Climate Control', 'Leather Seats', 'Navigation', 'Panoramic Roof'], safety: ['8 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'City Safety', 'Lane Keeping Aid'], dimensions: { length: 4625, width: 1891, height: 1651, wheelbase: 2853 } },
                        { displacement: '3.0', fuel_type: 'Diesel', power_range: [215, 250], torque: [440, 500, 550], transmission: ['automatic'], drive_type: ['fwd', 'awd'], emissions: [175, 185, 195], consumption: { urban: [8, 8.5, 9], extra_urban: [5.5, 6, 6.5], combined: [7, 7.5, 8] }, eco_label: ['E', 'F'], euro_standard: 'EURO 5', features: ['I-SEP', 'Climate Control', 'Leather Seats', 'Navigation', 'Panoramic Roof'], safety: ['8 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'City Safety', 'Lane Keeping Aid', 'Driver Assist'], dimensions: { length: 4625, width: 1891, height: 1651, wheelbase: 2853 } }
                    ],
                    trims: ['T5', 'T6', 'T5 AWD', 'T6 AWD', 'R-Design', 'Inscription']
                }
            ]
        }
    },
    'Lexus': {
        'IS': {
            description: 'Lexus IS is a compact luxury car produced by Lexus since 2005',
            generations: [
                {
                    name: 'XE20',
                    years: { start: 2005, end: 2013 },
                    type_codes: ['XE20'],
                    platforms: ['LGS'],
                    engines: [
                        { displacement: '2.0', fuel_type: 'Petrol', power_range: [204, 241], torque: [250, 280, 310], transmission: ['automatic'], drive_type: ['fwd', 'awd'], emissions: [185, 195, 205], consumption: { urban: [9, 9.5, 10], extra_urban: [6.5, 7, 7.5], combined: [8, 8.5, 9] }, eco_label: ['E', 'F'], euro_standard: 'EURO 5', features: ['Hybrid System', 'Climate Control', 'Leather Seats', 'Navigation', 'Mark Levinson Sound'], safety: ['8 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Pre-Collision System', 'Lane Departure Alert'], dimensions: { length: 4630, width: 1810, height: 1445, wheelbase: 2800 } },
                        { displacement: '3.5', fuel_type: 'Petrol', power_range: [311, 435], torque: [400, 450, 500], transmission: ['automatic'], drive_type: ['awd'], emissions: [230, 240, 250], consumption: { urban: [12, 12.5, 13], extra_urban: [9, 9.5, 10], combined: [10.5, 11, 11.5] }, eco_label: ['G', 'H'], euro_standard: 'EURO 5', features: ['Climate Control', 'Leather Seats', 'Navigation', 'Mark Levinson Sound', 'Heated Seats'], safety: ['8 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Pre-Collision System', 'Lane Departure Alert', 'Blind Spot Monitor'], dimensions: { length: 4630, width: 1810, height: 1445, wheelbase: 2800 } }
                    ],
                    trims: ['200', '250', '300', '350', '350 AWD', '500']
                }
            ]
        }
    },
    'Jaguar': {
        'XE': {
            description: 'Jaguar XE is a compact luxury car produced by Jaguar since 2015',
            generations: [
                {
                    name: 'X760',
                    years: { start: 2015, end: 2020 },
                    type_codes: ['X760'],
                    platforms: ['JLR D8'],
                    engines: [
                        { displacement: '2.0', fuel_type: 'Petrol', power_range: [177, 247], torque: [280, 320, 350], transmission: ['automatic'], drive_type: ['fwd', 'awd'], emissions: [180, 190, 200], consumption: { urban: [9, 9.5, 10], extra_urban: [6.5, 7, 7.5], combined: [8, 8.5, 9] }, eco_label: ['E', 'F'], euro_standard: 'EURO 6', features: ['Climate Control', 'Leather Seats', 'Navigation', 'Bose Sound', 'Heated Seats'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Lane Keep Assist', 'Traffic Sign Recognition'], dimensions: { length: 4635, width: 1865, height: 1455, wheelbase: 2790 } },
                        { displacement: '2.0', fuel_type: 'Diesel', power_range: [148, 180], torque: [350, 400, 450], transmission: ['automatic'], drive_type: ['fwd', 'awd'], emissions: [145, 155, 165], consumption: { urban: [7, 7.5, 8], extra_urban: [5, 5.5, 6], combined: [6, 6.5, 7] }, eco_label: ['D', 'E'], euro_standard: 'EURO 6', features: ['Climate Control', 'Leather Seats', 'Navigation', 'Bose Sound', 'Heated Seats', 'Diesel Particulate Filter'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Lane Keep Assist', 'Traffic Sign Recognition', 'Blind Spot Monitor'], dimensions: { length: 4635, width: 1865, height: 1455, wheelbase: 2790 } }
                    ],
                    trims: ['150', '200', '250', '300', '300 AWD', 'S']
                }
            ]
        }
    },
    'Land Rover': {
        'Range Rover': {
            description: 'Range Rover is a luxury SUV produced by Land Rover since 1970',
            generations: [
                {
                    name: 'L322',
                    years: { start: 2002, end: 2009 },
                    type_codes: ['L322'],
                    platforms: ['L322'],
                    engines: [
                        { displacement: '4.4', fuel_type: 'Diesel', power_range: { start: 258, end: 338 }, torque: [600, 650, 700], transmission: ['automatic'], drive_type: ['awd'], emissions: [200, 210, 220], consumption: { urban: [10, 10.5, 11], extra_urban: [7.5, 8, 8.5], combined: [9, 9.5, 10] }, eco_label: ['F', 'G'], euro_standard: 'EURO 5', features: ['Climate Control', 'Leather Seats', 'Navigation', 'Bose Sound', 'Panoramic Roof', 'Air Suspension'], safety: ['8 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Hill Descent Control', 'Terrain Response'], dimensions: { length: 4850, width: 1990, height: 1850, wheelbase: 2920 } },
                        { displacement: '4.2', fuel_type: 'Petrol', power_range: { start: 395, end: 470 }, torque: [500, 550, 600], transmission: ['automatic'], drive_type: ['awd'], emissions: [250, 260, 270], consumption: { urban: [13, 13.5, 14], extra_urban: [9.5, 10, 10.5], combined: [11.5, 12, 12.5] }, eco_label: ['G', 'H'], euro_standard: 'EURO 5', features: ['Climate Control', 'Leather Seats', 'Navigation', 'Bose Sound', 'Panoramic Roof', 'Air Suspension', 'Supercharged'], safety: ['8 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Hill Descent Control', 'Terrain Response', 'Blind Spot Monitor'], dimensions: { length: 4850, width: 1990, height: 1850, wheelbase: 2920 } }
                    ],
                    trims: ['Vogue', 'Supercharged', 'Autobiography', 'SVAutobiography']
                }
            ]
        }
    },
    'Fiat': {
        '500': {
            description: 'Fiat 500 is a subcompact car produced by Fiat since 2007',
            generations: [
                {
                    name: '1',
                    years: { start: 2007, end: 2020 },
                    type_codes: ['1'],
                    platforms: ['CDW17'],
                    engines: [
                        { displacement: '1.2', fuel_type: 'Petrol', power_range: [69, 107], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [120, 130, 140], consumption: { urban: [5, 5.5, 6], extra_urban: [3.5, 4, 4.5], combined: [4.2, 4.6, 5] }, eco_label: ['B', 'C'], euro_standard: 'EURO 5', features: ['ABS', 'Power Steering', 'Climate Control', 'Electric Windows'], safety: ['Driver Airbag', 'Passenger Airbag', 'Side Airbags'], dimensions: { length: 3605, width: 1620, height: 1495, wheelbase: 2450 } },
                        { displacement: '1.4', fuel_type: 'Petrol', power_range: { start: 118, end: 152 }, torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [145, 155, 165], consumption: { urban: [6, 6.5, 7], extra_urban: [4.5, 5, 5.5], combined: [5, 5.5, 6] }, eco_label: ['C', 'D'], euro_standard: 'EURO 6', features: ['ABS', 'ESP', 'Climate Control', 'Leather Seats', 'Uconnect'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist'], dimensions: { length: 3605, width: 1620, height: 1495, wheelbase: 2450 } },
                        { displacement: '1.3', fuel_type: 'Hybrid', power_range: [118, 137], torque: [250, 280, 310], transmission: ['automatic'], drive_type: ['fwd'], emissions: [110, 120, 130], consumption: { urban: [4.5, 5, 5.5], extra_urban: [3.5, 4, 4.5], combined: [4, 4.5, 5] }, eco_label: ['A', 'B'], euro_standard: 'EURO 6', features: ['ABS', 'ESP', 'Climate Control', 'Uconnect', 'Eco Mode'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Hill Start Assist'], dimensions: { length: 3605, width: 1620, height: 1495, wheelbase: 2450 } }
                    ],
                    trims: ['1.2', '1.4', '1.3 Hybrid', 'Pop', 'Active', 'Lounge', 'Sport', 'Turbo']
                }
            ]
        }
    },
    'Alfa Romeo': {
        'Giulia': {
            description: 'Alfa Romeo Giulia is a compact luxury car produced by Alfa Romeo since 2015',
            generations: [
                {
                    name: '952',
                    years: { start: 2015, end: 2020 },
                    type_codes: ['952'],
                    platforms: ['GDP'],
                    engines: [
                        { displacement: '2.0', fuel_type: 'Petrol', power_range: [207, 285], torque: [300, 350, 400], transmission: ['automatic'], drive_type: ['fwd', 'awd'], emissions: [185, 195, 205], consumption: { urban: [9, 9.5, 10], extra_urban: [6.5, 7, 7.5], combined: [8, 8.5, 9] }, eco_label: ['E', 'F'], euro_standard: 'EURO 6', features: ['Climate Control', 'Leather Seats', 'Navigation', 'Bose Sound', 'Heated Seats', 'Alfahome'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Lane Keep Assist', 'Traffic Sign Recognition'], dimensions: { length: 4625, width: 1835, height: 1435, wheelbase: 2830 } },
                        { displacement: '2.2', fuel_type: 'Petrol', power_range: { start: 237, end: 306 }, torque: [450, 500, 550], transmission: ['automatic'], drive_type: ['awd'], emissions: [200, 210, 220], consumption: { urban: [10, 10.5, 11], extra_urban: [7.5, 8, 8.5], combined: [9, 9.5, 10] }, eco_label: ['F', 'G'], euro_standard: 'EURO 6', features: ['Climate Control', 'Leather Seats', 'Navigation', 'Bose Sound', 'Heated Seats', 'Alfahome', 'Adaptive Suspension'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Lane Keep Assist', 'Traffic Sign Recognition', 'Blind Spot Monitor'], dimensions: { length: 4625, width: 1835, height: 1435, wheelbase: 2830 } },
                        { displacement: '5.0', fuel_type: 'Petrol', power_range: { start: 405, end: 505 }, torque: [500, 550, 600], transmission: ['automatic'], drive_type: ['rwd'], emissions: [240, 250, 260], consumption: { urban: [12, 12.5, 13], extra_urban: [9, 9.5, 10], combined: [10.5, 11, 11.5] }, eco_label: ['G', 'H'], euro_standard: 'EURO 6', features: ['Climate Control', 'Leather Seats', 'Navigation', 'Bose Sound', 'Heated Seats', 'Alfahome', 'Adaptive Suspension', 'Carbon Fiber Trim'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Lane Keep Assist', 'Traffic Sign Recognition', 'Blind Spot Monitor', 'Parking Sensors'], dimensions: { length: 4625, width: 1835, height: 1435, wheelbase: 2830 } }
                    ],
                    trims: ['200', '300', '300 Ti', '300 Quadrifoglio', '430', '430 Quadrifoglio']
                }
            ]
        }
    },
    'Lancia': {
        'Delta': {
            description: 'Lancia Delta is a compact car produced by Lancia since 1979',
            generations: [
                {
                    name: '8',
                    years: { start: 1993, end: 2001 },
                    type_codes: ['8'],
                    platforms: ['Type 168'],
                    engines: [
                        { displacement: '1.6', fuel_type: 'Petrol', power_range: [100, 120], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [140, 150, 160], consumption: { urban: [6.5, 7, 7.5], extra_urban: [4.5, 5, 5.5], combined: [5.5, 6, 6.5] }, eco_label: ['C', 'D'], euro_standard: 'EURO 3', features: ['ABS', 'Power Steering', 'Climate Control', 'Electric Windows'], safety: ['Driver Airbag', 'Passenger Airbag', 'Side Airbags'], dimensions: { length: 4425, width: 1750, height: 1455, wheelbase: 2570 } },
                        { displacement: '2.0', fuel_type: 'Petrol', power_range: [150, 180], torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [155, 165, 175], consumption: { urban: [7.5, 8, 8.5], extra_urban: [5.5, 6, 6.5], combined: [6.5, 7, 7.5] }, eco_label: ['D', 'E'], euro_standard: 'EURO 4', features: ['ABS', 'ESP', 'Climate Control', 'Leather Seats', 'Sports Mode'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist'], dimensions: { length: 4425, width: 1750, height: 1455, wheelbase: 2570 } }
                    ],
                    trims: ['1.6', '1.8', '2.0', '2.0 Turbo', 'Integrale', 'HPE']
                }
            ]
        }
    },
    'Citroen': {
        'C3': {
            description: 'Citroen C3 is a subcompact car produced by Citroen since 2002',
            generations: [
                {
                    name: 'II',
                    years: { start: 2002, end: 2009 },
                    type_codes: ['2'],
                    platforms: ['PSA A1'],
                    engines: [
                        { displacement: '1.6', fuel_type: 'Petrol', power_range: [110, 140], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [145, 155, 165], consumption: { urban: [6.5, 7, 7.5], extra_urban: [4.5, 5, 5.5], combined: [5.5, 6, 6.5] }, eco_label: ['C', 'D'], euro_standard: 'EURO 4', features: ['ABS', 'ESP', 'Climate Control', 'Electric Windows', 'Air Suspension'], safety: ['Driver Airbag', 'Passenger Airbag', 'Side Airbags'], dimensions: { length: 4085, width: 1725, height: 1495, wheelbase: 2540 } },
                        { displacement: '1.6', fuel_type: 'HDi', power_range: [92, 115], torque: [250, 280, 310], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [120, 130, 140], consumption: { urban: [5, 5.5, 6], extra_urban: [3.5, 4, 4.5], combined: [4.2, 4.6, 5] }, eco_label: ['B', 'C'], euro_standard: 'EURO 4', features: ['ABS', 'ESP', 'Climate Control', 'Air Suspension', 'Diesel Particulate Filter'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Diesel Particulate Filter'], dimensions: { length: 4085, width: 1725, height: 1495, wheelbase: 2540 } }
                    ],
                    trims: ['1.6', '1.6 HDi', '1.6 VTS', '1.6 HDi VTS', 'Santos', 'Intricite']
                }
            ]
        }
    },
    'DS': {
        'DS3': {
            description: 'DS 3 is a subcompact car produced by DS since 2009',
            generations: [
                {
                    name: 'NP',
                    years: { start: 2009, end: 2016 },
                    type_codes: ['NP'],
                    platforms: ['PSA A1'],
                    engines: [
                        { displacement: '1.6', fuel_type: 'Petrol', power_range: [110, 155], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [145, 155, 165], consumption: { urban: [6.5, 7, 7.5], extra_urban: [4.5, 5, 5.5], combined: [5.5, 6, 6.5] }, eco_label: ['C', 'D'], euro_standard: 'EURO 5', features: ['ABS', 'ESP', 'Climate Control', 'Electric Windows', 'Air Suspension'], safety: ['Driver Airbag', 'Passenger Airbag', 'Side Airbags'], dimensions: { length: 4085, width: 1775, height: 1495, wheelbase: 2540 } },
                        { displacement: '1.6', fuel_type: 'BlueHDi', power_range: [100, 120], torque: [250, 280, 310], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [115, 125, 135], consumption: { urban: [5, 5.5, 6], extra_urban: [3.5, 4, 4.5], combined: [4.2, 4.6, 5] }, eco_label: ['A', 'B'], euro_standard: 'EURO 5', features: ['ABS', 'ESP', 'Climate Control', 'Air Suspension', 'Diesel Particulate Filter'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Diesel Particulate Filter'], dimensions: { length: 4085, width: 1775, height: 1495, wheelbase: 2540 } }
                    ],
                    trims: ['1.6 VTi', '1.6 HDi', '1.6 BlueHDi', 'DS3 Performance', 'DS3 Crossback']
                }
            ]
        }
    },
    'Suzuki': {
        'Swift': {
            description: 'Suzuki Swift is a subcompact car produced by Suzuki since 2005',
            generations: [
                {
                    name: 'SZ',
                    years: { start: 2005, end: 2010 },
                    type_codes: ['SZ'],
                    platforms: ['SZ'],
                    engines: [
                        { displacement: '1.2', fuel_type: 'Petrol', power_range: [90, 110], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [130, 140, 150], consumption: { urban: [6, 6.5, 7], extra_urban: [4.5, 5, 5.5], combined: [5, 5.5, 6] }, eco_label: ['C', 'D'], euro_standard: 'EURO 4', features: ['ABS', 'Power Steering', 'Climate Control', 'Electric Windows'], safety: ['Driver Airbag', 'Passenger Airbag', 'Side Airbags'], dimensions: { length: 4025, width: 1725, height: 1495, wheelbase: 2540 } },
                        { displacement: '1.4', fuel_type: 'Petrol', power_range: { start: 120, end: 150 }, torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [145, 155, 165], consumption: { urban: [6.5, 7, 7.5], extra_urban: [5, 5.5, 6], combined: [5.5, 6, 6.5] }, eco_label: ['D', 'E'], euro_standard: 'EURO 4', features: ['ABS', 'ESP', 'Climate Control', 'Leather Seats'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist'], dimensions: { length: 4025, width: 1725, height: 1495, wheelbase: 2540 } }
                    ],
                    trims: ['1.2', '1.4', '1.6', 'GS', 'Sport', 'Suzuki']
                }
            ]
        }
    },
    'Chevrolet': {
        'Malibu': {
            description: 'Chevrolet Malibu is a mid-size car produced by Chevrolet since 1984',
            generations: [
                {
                    name: 'E',
                    years: { start: 2013, end: 2018 },
                    type_codes: ['E'],
                    platforms: ['GM Epsilon II'],
                    engines: [
                        { displacement: '1.5', fuel_type: 'Petrol', power_range: [160, 180], torque: [200, 220, 250], transmission: ['automatic'], drive_type: ['fwd'], emissions: [165, 175, 185], consumption: { urban: [8, 8.5, 9], extra_urban: [6, 6.5, 7], combined: [7, 7.5, 8] }, eco_label: ['D', 'E'], euro_standard: 'EURO 6', features: ['ABS', 'ESP', 'Climate Control', 'Leather Seats', 'Navigation'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Lane Keep Assist'], dimensions: { length: 4785, width: 1855, height: 1490, wheelbase: 2835 } },
                        { displacement: '2.0', fuel_type: 'Petrol', power_range: { start: 180, end: 250 }, torque: [250, 280, 310], transmission: ['automatic'], drive_type: ['fwd'], emissions: [185, 195, 205], consumption: { urban: [9, 9.5, 10], extra_urban: [7, 7.5, 8], combined: [8, 8.5, 9] }, eco_label: ['E', 'F'], euro_standard: 'EURO 6', features: ['ABS', 'ESP', 'Climate Control', 'Leather Seats', 'Navigation', 'Heated Seats'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Lane Keep Assist', 'Blind Spot Monitor'], dimensions: { length: 4785, width: 1855, height: 1490, wheelbase: 2835 } },
                        { displacement: '2.0', fuel_type: 'Diesel', power_range: { start: 150, end: 170 }, torque: [300, 350, 400], transmission: ['automatic'], drive_type: ['fwd'], emissions: [155, 165, 175], consumption: { urban: [7.5, 8, 8.5], extra_urban: [5.5, 6, 6.5], combined: [6.5, 7, 7.5] }, eco_label: ['D', 'E'], euro_standard: 'EURO 6', features: ['ABS', 'ESP', 'Climate Control', 'Navigation', 'Diesel Particulate Filter'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Lane Keep Assist', 'Blind Spot Monitor', 'Parking Sensors'], dimensions: { length: 4785, width: 1855, height: 1490, wheelbase: 2835 } }
                    ],
                    trims: ['1.5', '2.0', '2.0 Diesel', 'Premier', 'LT', 'RS']
                }
            ]
        }
    },
    'Chrysler': {
        '300': {
            description: 'Chrysler 300 is a full-size car produced by Chrysler since 2005',
            generations: [
                {
                    name: 'LX',
                    years: { start: 2005, end: 2010 },
                    type_codes: ['LX'],
                    platforms: ['JS'],
                    engines: [
                        { displacement: '3.6', fuel_type: 'Petrol', power_range: { start: 300, end: 360 }, torque: [350, 400, 450], transmission: ['automatic'], drive_type: ['fwd', 'awd'], emissions: [210, 220, 230], consumption: { urban: [11, 11.5, 12], extra_urban: [8, 8.5, 9], combined: [9.5, 10, 10.5] }, eco_label: ['F', 'G'], euro_standard: 'EURO 5', features: ['ABS', 'ESP', 'Climate Control', 'Leather Seats', 'Navigation', 'Heated Seats'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Lane Keep Assist'], dimensions: { length: 5100, width: 1930, height: 1520, wheelbase: 3050 } },
                        { displacement: '5.7', fuel_type: 'Petrol', power_range: { start: 395, end: 470 }, torque: [500, 550, 600], transmission: ['automatic'], drive_type: ['fwd', 'awd'], emissions: [250, 260, 270], consumption: { urban: [13, 13.5, 14], extra_urban: [9.5, 10, 10.5], combined: [11.5, 12, 12.5] }, eco_label: ['G', 'H'], euro_standard: 'EURO 5', features: ['ABS', 'ESP', 'Climate Control', 'Leather Seats', 'Navigation', 'Heated Seats', 'Bose Sound'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Lane Keep Assist', 'Blind Spot Monitor', 'Parking Sensors'], dimensions: { length: 5100, width: 1930, height: 1520, wheelbase: 3050 } },
                        { displacement: '6.4', fuel_type: 'Petrol', power_range: { start: 485, end: 612 }, torque: [600, 650, 700], transmission: ['automatic'], drive_type: ['rwd'], emissions: [280, 290, 300], consumption: { urban: [15, 15.5, 16], extra_urban: [11, 11.5, 12], combined: [13, 13.5, 14] }, eco_label: ['H', 'I'], euro_standard: 'EURO 5', features: ['ABS', 'ESP', 'Climate Control', 'Leather Seats', 'Navigation', 'Heated Seats', 'Bose Sound', 'Performance Package'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Lane Keep Assist', 'Blind Spot Monitor', 'Parking Sensors', 'Stability Control'], dimensions: { length: 5100, width: 1930, height: 1520, wheelbase: 3050 } }
                    ],
                    trims: ['300', '300S', '300C', '300C HEMI', '300C SRT8']
                }
            ]
        }
    },
    'Dodge': {
        'Charger': {
            description: 'Dodge Charger is a full-size car produced by Dodge since 1966',
            generations: [
                {
                    name: 'LX',
                    years: { start: 2006, end: 2010 },
                    type_codes: ['LX'],
                    platforms: ['JS'],
                    engines: [
                        { displacement: '3.6', fuel_type: 'Petrol', power_range: { start: 300, end: 360 }, torque: [350, 400, 450], transmission: ['manual', 'automatic'], drive_type: ['rwd'], emissions: [210, 220, 230], consumption: { urban: [11, 11.5, 12], extra_urban: [8, 8.5, 9], combined: [9.5, 10, 10.5] }, eco_label: ['F', 'G'], euro_standard: 'EURO 5', features: ['ABS', 'ESP', 'Climate Control', 'Leather Seats', 'Navigation', 'Heated Seats'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Lane Keep Assist'], dimensions: { length: 4925, width: 1880, height: 1490, wheelbase: 3050 } },
                        { displacement: '5.7', fuel_type: 'Petrol', power_range: { start: 395, end: 470 }, torque: [500, 550, 600], transmission: ['manual', 'automatic'], drive_type: ['rwd'], emissions: [250, 260, 270], consumption: { urban: [13, 13.5, 14], extra_urban: [9.5, 10, 10.5], combined: [11.5, 12, 12.5] }, eco_label: ['G', 'H'], euro_standard: 'EURO 5', features: ['ABS', 'ESP', 'Climate Control', 'Leather Seats', 'Navigation', 'Heated Seats', 'Bose Sound', 'Performance Package'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Lane Keep Assist', 'Blind Spot Monitor', 'Parking Sensors'], dimensions: { length: 4925, width: 1880, height: 1490, wheelbase: 3050 } },
                        { displacement: '6.1', fuel_type: 'Petrol', power_range: { start: 425, end: 500 }, torque: [600, 650, 700], transmission: ['manual', 'automatic'], drive_type: ['rwd'], emissions: [280, 290, 300], consumption: { urban: [15, 15.5, 16], extra_urban: [11, 11.5, 12], combined: [13, 13.5, 14] }, eco_label: ['H', 'I'], euro_standard: 'EURO 5', features: ['ABS', 'ESP', 'Climate Control', 'Leather Seats', 'Navigation', 'Heated Seats', 'Bose Sound', 'Performance Package', 'Wide Body Kit'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Lane Keep Assist', 'Blind Spot Monitor', 'Parking Sensors', 'Stability Control'], dimensions: { length: 4925, width: 1980, height: 1490, wheelbase: 3050 } }
                    ],
                    trims: ['SXT', 'RT', 'R/T', 'Challenger SRT8', 'Charger SRT8']
                }
            ]
        }
    },
    'Ram': {
        '1500': {
            description: 'Ram 1500 is a pickup truck produced by Ram since 1981',
            generations: [
                {
                    name: 'TH',
                    years: { start: 2009, end: 2018 },
                    type_codes: ['TH'],
                    platforms: ['D2'],
                    engines: [
                        { displacement: '3.6', fuel_type: 'Petrol', power_range: { start: 305, end: 395 }, torque: [350, 400, 450], transmission: ['manual', 'automatic'], drive_type: ['rwd', 'awd'], emissions: [215, 225, 235], consumption: { urban: [11, 11.5, 12], extra_urban: [8.5, 9, 9.5], combined: [10, 10.5, 11] }, eco_label: ['F', 'G'], euro_standard: 'EURO 5', features: ['ABS', 'ESP', 'Climate Control', 'Leather Seats', 'Navigation', 'Heated Seats', 'Towing Package'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Lane Keep Assist', 'Blind Spot Monitor', 'Parking Sensors'], dimensions: { length: 5785, width: 2030, height: 1740, wheelbase: 3505 } },
                        { displacement: '5.7', fuel_type: 'Petrol', power_range: { start: 395, end: 515 }, torque: [500, 550, 600], transmission: ['automatic'], drive_type: ['rwd', 'awd'], emissions: [255, 265, 275], consumption: { urban: [13, 13.5, 14], extra_urban: [9.5, 10, 10.5], combined: [11.5, 12, 12.5] }, eco_label: ['G', 'H'], euro_standard: 'EURO 5', features: ['ABS', 'ESP', 'Climate Control', 'Leather Seats', 'Navigation', 'Heated Seats', 'Towing Package', 'Bose Sound'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Lane Keep Assist', 'Blind Spot Monitor', 'Parking Sensors', 'Stability Control'], dimensions: { length: 5785, width: 2030, height: 1740, wheelbase: 3505 } },
                        { displacement: '6.7', fuel_type: 'Diesel', power_range: { start: 370, end: 470 }, torque: [600, 650, 700], transmission: ['automatic'], drive_type: ['rwd', 'awd'], emissions: [200, 210, 220], consumption: { urban: [10, 10.5, 11], extra_urban: [7.5, 8, 8.5], combined: [9, 9.5, 10] }, eco_label: ['E', 'F'], euro_standard: 'EURO 5', features: ['ABS', 'ESP', 'Climate Control', 'Leather Seats', 'Navigation', 'Heated Seats', 'Towing Package', 'Diesel Particulate Filter'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Lane Keep Assist', 'Blind Spot Monitor', 'Parking Sensors', 'Stability Control', 'Diesel Particulate Filter'], dimensions: { length: 5785, width: 2030, height: 1740, wheelbase: 3505 } }
                    ],
                    trims: ['1500', '1500 Crew Cab', '1500 Quad Cab', '1500 Mega Cab', 'Laramie', 'Big Horn', 'Outdoorsman', 'Crew Cab']
                }
            ]
        }
    },
    'Tesla': {
        'Model 3': {
            description: 'Tesla Model 3 is a compact electric car produced by Tesla since 2017',
            generations: [
                {
                    name: 'R1',
                    years: { start: 2017, end: 2020 },
                    type_codes: ['R1'],
                    platforms: ['Tesla Platform'],
                    engines: [
                        { displacement: 'Standard Range', fuel_type: 'Electric', power_range: [263, 283], torque: [300, 350, 400], transmission: ['single_speed'], drive_type: ['fwd'], emissions: [0, 0, 0], consumption: { urban: [150, 160, 170], extra_urban: [120, 130, 140], combined: [130, 140, 150] }, eco_label: ['A', 'A+'], euro_standard: 'EURO 6', features: ['Autopilot', 'Climate Control', 'Heated Seats', '8-inch Touchscreen', 'Supercharging'], safety: ['8 Airbags', 'Automatic Emergency Braking', 'Lane Departure Warning', 'Blind Spot Monitoring', 'Summon', 'Auto Lane Change'], dimensions: { length: 4694, width: 1850, height: 1444, wheelbase: 2875 } },
                        { displacement: 'Long Range', fuel_type: 'Electric', power_range: { start: 353, end: 374 }, torque: [400, 450, 500], transmission: ['single_speed'], drive_type: ['awd'], emissions: [0, 0, 0], consumption: { urban: [170, 180, 190], extra_urban: [140, 150, 160], combined: [150, 160, 170] }, eco_label: ['A', 'A+'], euro_standard: 'EURO 6', features: ['Autopilot', 'Climate Control', 'Heated Seats', '15-inch Touchscreen', 'Supercharging', 'Ludicrous Mode'], safety: ['8 Airbags', 'Automatic Emergency Braking', 'Lane Departure Warning', 'Blind Spot Monitoring', 'Summon', 'Auto Lane Change', 'Emergency Lane Departure Avoidance'], dimensions: { length: 4694, width: 1850, height: 1444, wheelbase: 2875 } },
                        { displacement: 'Performance', fuel_type: 'Electric', power_range: { start: 450, end: 500 }, torque: [500, 550, 600], transmission: ['single_speed'], drive_type: ['awd'], emissions: [0, 0, 0], consumption: { urban: [180, 190, 200], extra_urban: [150, 160, 170], combined: [160, 170, 180] }, eco_label: ['A', 'A+'], euro_standard: 'EURO 6', features: ['Autopilot', 'Climate Control', 'Heated Seats', '15-inch Touchscreen', 'Supercharging', 'Ludicrous Mode', 'Track Mode'], safety: ['8 Airbags', 'Automatic Emergency Braking', 'Lane Departure Warning', 'Blind Spot Monitoring', 'Summon', 'Auto Lane Change', 'Emergency Lane Departure Avoidance', 'Collision Avoidance'], dimensions: { length: 4694, width: 1850, height: 1444, wheelbase: 2875 } }
                    ],
                    trims: ['Rear-Wheel Drive', 'Long Range AWD', 'Performance']
                }
            ]
        }
    },
    'Porsche': {
        '911': {
            description: 'Porsche 911 is a sports car produced by Porsche since 1964',
            generations: [
                {
                    name: '993',
                    years: { start: 1994, end: 2004 },
                    type_codes: ['993'],
                    platforms: ['993'],
                    engines: [
                        { displacement: '3.6', fuel_type: 'TwinTurbo', power_range: { start: 379, end: 517 }, torque: [450, 500, 550], transmission: ['manual', 'automatic'], drive_type: ['rwd', 'awd'], emissions: [220, 230, 240], consumption: { urban: [12, 12.5, 13], extra_urban: [8.5, 9, 9.5], combined: [10.5, 11, 11.5] }, eco_label: ['G', 'H'], euro_standard: 'EURO 5', features: ['Active Suspension', 'Climate Control', 'Leather Seats', 'Bose Sound', 'Sports Mode', 'PASM'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Stability Control'], dimensions: { length: 4501, width: 1834, height: 1341, wheelbase: 2408 } },
                        { displacement: '3.8', fuel_type: 'TwinTurbo', power_range: { start: 493, end: 640 }, torque: [550, 600, 650], transmission: ['manual', 'automatic'], drive_type: ['rwd', 'awd'], emissions: [260, 270, 280], consumption: { urban: [15, 15.5, 16], extra_urban: [10.5, 11, 11.5], combined: [13, 13.5, 14] }, eco_label: ['H', 'I'], euro_standard: 'EURO 5', features: ['Active Suspension', 'Climate Control', 'Leather Seats', 'Bose Sound', 'Sports Mode', 'PASM', 'PDK'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Stability Control', 'PDK Launch Control'], dimensions: { length: 4501, width: 1834, height: 1341, wheelbase: 2408 } },
                        { displacement: '4.0', fuel_type: 'TwinTurbo', power_range: { start: 550, end: 640 }, torque: [600, 650, 700], transmission: ['manual', 'automatic'], drive_type: ['rwd', 'awd'], emissions: [280, 290, 300], consumption: { urban: [16, 16.5, 17], extra_urban: [11.5, 12, 12.5], combined: [14, 14.5, 15] }, eco_label: ['I', 'J'], euro_standard: 'EURO 5', features: ['Active Suspension', 'Climate Control', 'Leather Seats', 'Bose Sound', 'Sports Mode', 'PASM', 'PDK', 'Aerodynamic Package'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Stability Control', 'PDK Launch Control', 'Aerodynamic Package'], dimensions: { length: 4501, width: 1834, height: 1341, wheelbase: 2408 } }
                    ],
                    trims: ['Carrera', 'Carrera S', 'Carrera 4', 'Carrera 4S', 'Targa', 'Turbo', 'Turbo S', 'GT3', 'GT2 RS']
                }
            ]
        }
    }
};

// Generar archivos con datos mejorados
Object.entries(brandData).forEach(([brand, models]) => {
    const output = {};
    output[brand] = {};

    Object.entries(models).forEach(([modelName, modelData]) => {
        output[brand][modelName] = {
            name: modelName,
            description: modelData.description,
            generations: modelData.generations
        };
    });

    const fileName = brand.replace(/ /g, '_').toLowerCase() + '.js';
    const filePath = 'database/json/' + fileName;
    fs.writeFileSync(filePath, 'export default ' + JSON.stringify(output, null, 2) + ');');
    console.log('Updated ' + filePath);
});

console.log('\nDone!');
