import fs from 'fs';

// Datos realistas por marca con especificaciones específicas
const brandSpecs = {
    'Opel': {
        'Corsa': {
            engines: [
                { displacement: '1.2', fuel_type: 'Petrol', power_range: [90, 115], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [130, 140, 150], consumption: { urban: [6, 6.5, 7], extra_urban: [4.5, 5, 5.5], combined: [5, 5.5, 6] }, eco_label: ['C', 'D'], euro_standard: 'EURO 5' },
                { displacement: '1.4', fuel_type: 'Petrol', power_range: [120, 150], torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [145, 155, 165], consumption: { urban: [6.5, 7, 7.5], extra_urban: [5, 5.5, 6], combined: [5.5, 6, 6.5] }, eco_label: ['D', 'E'], euro_standard: 'EURO 6' },
                { displacement: '1.4', fuel_type: 'Diesel', power_range: [90, 120], torque: [250, 280, 310], transmission: ['manual'], drive_type: ['fwd'], emissions: [120, 130, 140], consumption: { urban: [5, 5.5, 6], extra_urban: [3.5, 4, 4.5], combined: [4.2, 4.6, 5] }, eco_label: ['B', 'C'], euro_standard: 'EURO 6' }
            ]
        }
    },
    'Skoda': {
        'Octavia': {
            engines: [
                { displacement: '1.6', fuel_type: 'Petrol', power_range: [110, 150], torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['fwd', '4x4'], emissions: [140, 150, 160], consumption: { urban: [6.5, 7, 7.5], extra_urban: [4.5, 5, 5.5], combined: [5.5, 6, 6.5] }, eco_label: ['C', 'D'], euro_standard: 'EURO 5' },
                { displacement: '2.0', fuel_type: 'TDI', power_range: [150, 190], torque: [300, 350, 400], transmission: ['manual', 'automatic'], drive_type: ['fwd', '4x4'], emissions: [130, 140, 150], consumption: { urban: [5.5, 6, 6.5], extra_urban: [4, 4.5, 5], combined: [4.8, 5.2, 5.6] }, eco_label: ['B', 'C'], euro_standard: 'EURO 6' },
                { displacement: '1.5', fuel_type: 'TSI', power_range: [130, 180], torque: [250, 280, 310], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [145, 155, 165], consumption: { urban: [6, 6.5, 7], extra_urban: [4, 4.5, 5], combined: [5, 5.5, 6] }, eco_label: ['C', 'D'], euro_standard: 'EURO 6' }
            ]
        }
    },
    'Mazda': {
        'Mazda3': {
            engines: [
                { displacement: '1.6', fuel_type: 'Petrol', power_range: [105, 120], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [135, 145, 155], consumption: { urban: [6, 6.5, 7], extra_urban: [4.5, 5, 5.5], combined: [5, 5.5, 6] }, eco_label: ['C', 'D'], euro_standard: 'EURO 5' },
                { displacement: '2.0', fuel_type: 'Petrol', power_range: [150, 170], torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [155, 165, 175], consumption: { urban: [7, 7.5, 8], extra_urban: [5, 5.5, 6], combined: [6, 6.5, 7] }, eco_label: ['D', 'E'], euro_standard: 'EURO 6' },
                { displacement: '2.0', fuel_type: 'Diesel', power_range: [110, 150], torque: [250, 280, 310], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [125, 135, 145], consumption: { urban: [5, 5.5, 6], extra_urban: [3.5, 4, 4.5], combined: [4.2, 4.6, 5] }, eco_label: ['B', 'C'], euro_standard: 'EURO 6' }
            ]
        }
    },
    'Subaru': {
        'Impreza': {
            engines: [
                { displacement: '2.0', fuel_type: 'Petrol', power_range: [150, 170], torque: [250, 280, 310], transmission: ['manual', 'automatic'], drive_type: ['awd'], emissions: [165, 175, 185], consumption: { urban: [8, 8.5, 9], extra_urban: [6, 6.5, 7], combined: [7, 7.5, 8] }, eco_label: ['D', 'E'], euro_standard: 'EURO 5' },
                { displacement: '2.5', fuel_type: 'Petrol', power_range: [180, 200], torque: [300, 350, 400], transmission: ['manual', 'automatic'], drive_type: ['awd'], emissions: [185, 195, 205], consumption: { urban: [9, 9.5, 10], extra_urban: [7, 7.5, 8], combined: [8, 8.5, 9] }, eco_label: ['E', 'F'], euro_standard: 'EURO 6' },
                { displacement: '2.0', fuel_type: 'Diesel', power_range: [100, 140], torque: [280, 320, 350], transmission: ['manual', 'automatic'], drive_type: ['awd'], emissions: [140, 150, 160], consumption: { urban: [6.5, 7, 7.5], extra_urban: [5, 5.5, 6], combined: [5.5, 6, 6.5] }, eco_label: ['C', 'D'], euro_standard: 'EURO 6' }
            ]
        }
    },
    'Volvo': {
        'XC60': {
            engines: [
                { displacement: '2.0', fuel_type: 'Petrol', power_range: [190, 250], torque: [300, 350, 400], transmission: ['automatic'], drive_type: ['fwd', 'awd'], emissions: [175, 185, 195], consumption: { urban: [8.5, 9, 9.5], extra_urban: [6.5, 7, 7.5], combined: [7.5, 8, 8.5] }, eco_label: ['E', 'F'], euro_standard: 'EURO 6' },
                { displacement: '2.0', fuel_type: 'Diesel', power_range: [150, 190], torque: [350, 400, 450], transmission: ['automatic'], drive_type: ['fwd', 'awd'], emissions: [145, 155, 165], consumption: { urban: [7, 7.5, 8], extra_urban: [5, 5.5, 6], combined: [6, 6.5, 7] }, eco_label: ['D', 'E'], euro_standard: 'EURO 6' },
                { displacement: '2.0', fuel_type: 'Hybrid', power_range: [190, 250], torque: [400, 450, 500], transmission: ['automatic'], drive_type: ['fwd', 'awd'], emissions: [120, 130, 140], consumption: { urban: [6, 6.5, 7], extra_urban: [4, 4.5, 5], combined: [5, 5.5, 6] }, eco_label: ['B', 'C'], euro_standard: 'EURO 6' }
            ]
        }
    },
    'Lexus': {
        'IS': {
            engines: [
                { displacement: '2.0', fuel_type: 'Petrol', power_range: [204, 241], torque: [250, 280, 310], transmission: ['automatic'], drive_type: ['fwd', 'awd'], emissions: [185, 195, 205], consumption: { urban: [9, 9.5, 10], extra_urban: [7, 7.5, 8], combined: [8, 8.5, 9] }, eco_label: ['E', 'F'], euro_standard: 'EURO 6' },
                { displacement: '3.5', fuel_type: 'Petrol', power_range: [311, 467], torque: [400, 450, 500], transmission: ['automatic'], drive_type: ['awd'], emissions: [220, 230, 240], consumption: { urban: [11, 11.5, 12], extra_urban: [8.5, 9, 9.5], combined: [10, 10.5, 11] }, eco_label: ['G', 'H'], euro_standard: 'EURO 6' },
                { displacement: '2.5', fuel_type: 'Hybrid', power_range: [204, 215], torque: [350, 400, 450], transmission: ['automatic'], drive_type: ['fwd', 'awd'], emissions: [135, 145, 155], consumption: { urban: [6.5, 7, 7.5], extra_urban: [4.5, 5, 5.5], combined: [5.5, 6, 6.5] }, eco_label: ['C', 'D'], euro_standard: 'EURO 6' }
            ]
        }
    },
    'Jaguar': {
        'XE': {
            engines: [
                { displacement: '2.0', fuel_type: 'Petrol', power_range: [177, 247], torque: [280, 320, 350], transmission: ['automatic'], drive_type: ['fwd', 'awd'], emissions: [180, 190, 200], consumption: { urban: [9, 9.5, 10], extra_urban: [6.5, 7, 7.5], combined: [8, 8.5, 9] }, eco_label: ['E', 'F'], euro_standard: 'EURO 6' },
                { displacement: '2.0', fuel_type: 'Diesel', power_range: [148, 180], torque: [350, 400, 450], transmission: ['automatic'], drive_type: ['fwd', 'awd'], emissions: [145, 155, 165], consumption: { urban: [7, 7.5, 8], extra_urban: [5, 5.5, 6], combined: [6, 6.5, 7] }, eco_label: ['D', 'E'], euro_standard: 'EURO 6' },
                { displacement: '5.0', fuel_type: 'Petrol', power_range: [470, 542], torque: [500, 550, 600], transmission: ['automatic'], drive_type: ['rwd'], emissions: [250, 260, 270], consumption: { urban: [13, 13.5, 14], extra_urban: [9.5, 10, 10.5], combined: [11.5, 12, 12.5] }, eco_label: ['H', 'I'], euro_standard: 'EURO 6' }
            ]
        }
    },
    'Land Rover': {
        'Range Rover': {
            engines: [
                { displacement: '3.0', fuel_type: 'Petrol', power_range: [362, 523], torque: [500, 550, 600], transmission: ['automatic'], drive_type: ['awd'], emissions: [240, 250, 260], consumption: { urban: [12, 12.5, 13], extra_urban: [9, 9.5, 10], combined: [10.5, 11, 11.5] }, eco_label: ['G', 'H'], euro_standard: 'EURO 6' },
                { displacement: '4.4', fuel_type: 'Diesel', power_range: [258, 338], torque: [600, 650, 700], transmission: ['automatic'], drive_type: ['awd'], emissions: [200, 210, 220], consumption: { urban: [10, 10.5, 11], extra_urban: [7.5, 8, 8.5], combined: [9, 9.5, 10] }, eco_label: ['F', 'G'], euro_standard: 'EURO 6' },
                { displacement: '3.0', fuel_type: 'Hybrid', power_range: [395, 536], torque: [600, 650, 700], transmission: ['automatic'], drive_type: ['awd'], emissions: [180, 190, 200], consumption: { urban: [9, 9.5, 10], extra_urban: [6.5, 7, 7.5], combined: [8, 8.5, 9] }, eco_label: ['E', 'F'], euro_standard: 'EURO 6' }
            ]
        }
    },
    'Fiat': {
        '500': {
            engines: [
                { displacement: '1.2', fuel_type: 'Petrol', power_range: [69, 107], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [120, 130, 140], consumption: { urban: [5, 5.5, 6], extra_urban: [3.5, 4, 4.5], combined: [4.2, 4.6, 5] }, eco_label: ['B', 'C'], euro_standard: 'EURO 5' },
                { displacement: '1.4', fuel_type: 'Petrol', power_range: [118, 152], torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [145, 155, 165], consumption: { urban: [6, 6.5, 7], extra_urban: [4.5, 5, 5.5], combined: [5, 5.5, 6] }, eco_label: ['C', 'D'], euro_standard: 'EURO 6' },
                { displacement: '1.3', fuel_type: 'Hybrid', power_range: [118, 137], torque: [250, 280, 310], transmission: ['automatic'], drive_type: ['fwd'], emissions: [110, 120, 130], consumption: { urban: [4.5, 5, 5.5], extra_urban: [3.5, 4, 4.5], combined: [4, 4.5, 5] }, eco_label: ['A', 'B'], euro_standard: 'EURO 6' }
            ]
        }
    },
    'Alfa Romeo': {
        'Giulia': {
            engines: [
                { displacement: '2.0', fuel_type: 'Petrol', power_range: [207, 285], torque: [300, 350, 400], transmission: ['automatic'], drive_type: ['fwd', 'awd'], emissions: [185, 195, 205], consumption: { urban: [9, 9.5, 10], extra_urban: [6.5, 7, 7.5], combined: [8, 8.5, 9] }, eco_label: ['E', 'F'], euro_standard: 'EURO 6' },
                { displacement: '2.2', fuel_type: 'Petrol', power_range: [237, 306], torque: [350, 400, 450], transmission: ['automatic'], drive_type: ['awd'], emissions: [200, 210, 220], consumption: { urban: [10, 10.5, 11], extra_urban: [7.5, 8, 8.5], combined: [9, 9.5, 10] }, eco_label: ['F', 'G'], euro_standard: 'EURO 6' },
                { displacement: '5.0', fuel_type: 'Petrol', power_range: [405, 505], torque: [500, 550, 600], transmission: ['automatic'], drive_type: ['rwd'], emissions: [240, 250, 260], consumption: { urban: [12, 12.5, 13], extra_urban: [9, 9.5, 10], combined: [10.5, 11, 11.5] }, eco_label: ['G', 'H'], euro_standard: 'EURO 6' }
            ]
        }
    },
    'Lancia': {
        'Delta': {
            engines: [
                { displacement: '1.6', fuel_type: 'Petrol', power_range: [120, 150], torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [145, 155, 165], consumption: { urban: [6.5, 7, 7.5], extra_urban: [4.5, 5, 5.5], combined: [5.5, 6, 6.5] }, eco_label: ['C', 'D'], euro_standard: 'EURO 5' },
                { displacement: '2.0', fuel_type: 'Petrol', power_range: [150, 180], torque: [250, 280, 310], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [165, 175, 185], consumption: { urban: [7.5, 8, 8.5], extra_urban: [5.5, 6, 6.5], combined: [6.5, 7, 7.5] }, eco_label: ['D', 'E'], euro_standard: 'EURO 6' }
            ]
        }
    },
    'Citroen': {
        'C3': {
            engines: [
                { displacement: '1.2', fuel_type: 'Petrol', power_range: [83, 130], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [125, 135, 145], consumption: { urban: [5.5, 6, 6.5], extra_urban: [4, 4.5, 5], combined: [4.8, 5.2, 5.6] }, eco_label: ['B', 'C'], euro_standard: 'EURO 5' },
                { displacement: '1.5', fuel_type: 'Petrol', power_range: [110, 155], torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [145, 155, 165], consumption: { urban: [6, 6.5, 7], extra_urban: [4.5, 5, 5.5], combined: [5, 5.5, 6] }, eco_label: ['C', 'D'], euro_standard: 'EURO 6' },
                { displacement: '1.5', fuel_type: 'BlueHDi', power_range: [100, 130], torque: [250, 280, 310], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [115, 125, 135], consumption: { urban: [5, 5.5, 6], extra_urban: [3.5, 4, 4.5], combined: [4.2, 4.6, 5] }, eco_label: ['A', 'B'], euro_standard: 'EURO 6' }
            ]
        }
    },
    'DS': {
        'DS3': {
            engines: [
                { displacement: '1.2', fuel_type: 'Petrol', power_range: [110, 155], torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [145, 155, 165], consumption: { urban: [6, 6.5, 7], extra_urban: [4.5, 5, 5.5], combined: [5, 5.5, 6] }, eco_label: ['C', 'D'], euro_standard: 'EURO 5' },
                { displacement: '1.6', fuel_type: 'Petrol', power_range: [120, 165], torque: [250, 280, 310], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [155, 165, 175], consumption: { urban: [6.5, 7, 7.5], extra_urban: [5, 5.5, 6], combined: [5.5, 6, 6.5] }, eco_label: ['D', 'E'], euro_standard: 'EURO 6' },
                { displacement: '1.6', fuel_type: 'BlueHDi', power_range: [100, 130], torque: [250, 280, 310], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [120, 130, 140], consumption: { urban: [5, 5.5, 6], extra_urban: [3.5, 4, 4.5], combined: [4.2, 4.6, 5] }, eco_label: ['B', 'C'], euro_standard: 'EURO 6' }
            ]
        }
    },
    'Suzuki': {
        'Swift': {
            engines: [
                { displacement: '1.2', fuel_type: 'Petrol', power_range: [90, 120], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [130, 140, 150], consumption: { urban: [6, 6.5, 7], extra_urban: [4.5, 5, 5.5], combined: [5, 5.5, 6] }, eco_label: ['C', 'D'], euro_standard: 'EURO 5' },
                { displacement: '1.4', fuel_type: 'Petrol', power_range: [120, 150], torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [145, 155, 165], consumption: { urban: [6.5, 7, 7.5], extra_urban: [5, 5.5, 6], combined: [5.5, 6, 6.5] }, eco_label: ['D', 'E'], euro_standard: 'EURO 6' },
                { displacement: '1.4', fuel_type: 'Diesel', power_range: [90, 120], torque: [250, 280, 310], transmission: ['manual'], drive_type: ['fwd'], emissions: [120, 130, 140], consumption: { urban: [5, 5.5, 6], extra_urban: [3.5, 4, 4.5], combined: [4.2, 4.6, 5] }, eco_label: ['B', 'C'], euro_standard: 'EURO 6' }
            ]
        }
    },
    'Chevrolet': {
        'Malibu': {
            engines: [
                { displacement: '1.5', fuel_type: 'Petrol', power_range: [160, 180], torque: [200, 220, 250], transmission: ['automatic'], drive_type: ['fwd'], emissions: [165, 175, 185], consumption: { urban: [8, 8.5, 9], extra_urban: [6, 6.5, 7], combined: [7, 7.5, 8] }, eco_label: ['D', 'E'], euro_standard: 'EURO 6' },
                { displacement: '2.0', fuel_type: 'Petrol', power_range: [180, 250], torque: [250, 280, 310], transmission: ['automatic'], drive_type: ['fwd'], emissions: [185, 195, 205], consumption: { urban: [9, 9.5, 10], extra_urban: [7, 7.5, 8], combined: [8, 8.5, 9] }, eco_label: ['E', 'F'], euro_standard: 'EURO 6' },
                { displacement: '2.0', fuel_type: 'Diesel', power_range: [150, 170], torque: [300, 350, 400], transmission: ['automatic'], drive_type: ['fwd'], emissions: [155, 165, 175], consumption: { urban: [7.5, 8, 8.5], extra_urban: [5.5, 6, 6.5], combined: [6.5, 7, 7.5] }, eco_label: ['D', 'E'], euro_standard: 'EURO 6' }
            ]
        }
    },
    'Chrysler': {
        '300': {
            engines: [
                { displacement: '3.6', fuel_type: 'Petrol', power_range: [300, 360], torque: [350, 400, 450], transmission: ['automatic'], drive_type: ['fwd', 'awd'], emissions: [210, 220, 230], consumption: { urban: [11, 11.5, 12], extra_urban: [8, 8.5, 9], combined: [9.5, 10, 10.5] }, eco_label: ['F', 'G'], euro_standard: 'EURO 6' },
                { displacement: '5.7', fuel_type: 'Petrol', power_range: [395, 470], torque: [500, 550, 600], transmission: ['automatic'], drive_type: ['fwd', 'awd'], emissions: [250, 260, 270], consumption: { urban: [13, 13.5, 14], extra_urban: [9.5, 10, 10.5], combined: [11.5, 12, 12.5] }, eco_label: ['G', 'H'], euro_standard: 'EURO 6' },
                { displacement: '3.0', fuel_type: 'Diesel', power_range: [250, 300], torque: [450, 500, 550], transmission: ['automatic'], drive_type: ['fwd', 'awd'], emissions: [190, 200, 210], consumption: { urban: [9, 9.5, 10], extra_urban: [7, 7.5, 8], combined: [8, 8.5, 9] }, eco_label: ['E', 'F'], euro_standard: 'EURO 6' }
            ]
        }
    },
    'Dodge': {
        'Charger': {
            engines: [
                { displacement: '3.6', fuel_type: 'Petrol', power_range: [300, 360], torque: [350, 400, 450], transmission: ['manual', 'automatic'], drive_type: ['rwd'], emissions: [210, 220, 230], consumption: { urban: [11, 11.5, 12], extra_urban: [8, 8.5, 9], combined: [9.5, 10, 10.5] }, eco_label: ['F', 'G'], euro_standard: 'EURO 6' },
                { displacement: '5.7', fuel_type: 'Petrol', power_range: [395, 470], torque: [500, 550, 600], transmission: ['manual', 'automatic'], drive_type: ['rwd'], emissions: [250, 260, 270], consumption: { urban: [13, 13.5, 14], extra_urban: [9.5, 10, 10.5], combined: [11.5, 12, 12.5] }, eco_label: ['G', 'H'], euro_standard: 'EURO 6' },
                { displacement: '6.4', fuel_type: 'Petrol', power_range: [485, 612], torque: [600, 650, 700], transmission: ['manual', 'automatic'], drive_type: ['rwd'], emissions: [280, 290, 300], consumption: { urban: [15, 15.5, 16], extra_urban: [11, 11.5, 12], combined: [13, 13.5, 14] }, eco_label: ['H', 'I'], euro_standard: 'EURO 6' }
            ]
        }
    },
    'Ram': {
        '1500': {
            engines: [
                { displacement: '3.6', fuel_type: 'Petrol', power_range: [305, 395], torque: [350, 400, 450], transmission: ['manual', 'automatic'], drive_type: ['rwd', 'awd'], emissions: [215, 225, 235], consumption: { urban: [11, 11.5, 12], extra_urban: [8.5, 9, 9.5], combined: [10, 10.5, 11] }, eco_label: ['F', 'G'], euro_standard: 'EURO 6' },
                { displacement: '5.7', fuel_type: 'Petrol', power_range: [395, 515], torque: [500, 550, 600], transmission: ['automatic'], drive_type: ['rwd', 'awd'], emissions: [255, 265, 275], consumption: { urban: [13, 13.5, 14], extra_urban: [9.5, 10, 10.5], combined: [11.5, 12, 12.5] }, eco_label: ['G', 'H'], euro_standard: 'EURO 6' },
                { displacement: '6.7', fuel_type: 'Diesel', power_range: [370, 470], torque: [600, 650, 700], transmission: ['automatic'], drive_type: ['rwd', 'awd'], emissions: [200, 210, 220], consumption: { urban: [10, 10.5, 11], extra_urban: [7.5, 8, 8.5], combined: [9, 9.5, 10] }, eco_label: ['E', 'F'], euro_standard: 'EURO 6' }
            ]
        }
    },
    'Tesla': {
        'Model 3': {
            engines: [
                { displacement: 'Standard Range', fuel_type: 'Electric', power_range: [263, 283], torque: [300, 350, 400], transmission: ['single_speed'], drive_type: ['fwd'], emissions: [0, 0, 0], consumption: { urban: [150, 160, 170], extra_urban: [120, 130, 140], combined: [130, 140, 150] }, eco_label: ['A', 'A+'], euro_standard: 'EURO 6' },
                { displacement: 'Long Range', fuel_type: 'Electric', power_range: [353, 374], torque: [400, 450, 500], transmission: ['single_speed'], drive_type: ['awd'], emissions: [0, 0, 0], consumption: { urban: [170, 180, 190], extra_urban: [140, 150, 160], combined: [150, 160, 170] }, eco_label: ['A', 'A+'], euro_standard: 'EURO 6' },
                { displacement: 'Performance', fuel_type: 'Electric', power_range: [450, 500], torque: [500, 550, 600], transmission: ['single_speed'], drive_type: ['awd'], emissions: [0, 0, 0], consumption: { urban: [180, 190, 200], extra_urban: [150, 160, 170], combined: [160, 170, 180] }, eco_label: ['A', 'A+'], euro_standard: 'EURO 6' }
            ]
        }
    },
    'Porsche': {
        '911': {
            engines: [
                { displacement: '3.0', fuel_type: 'TwinTurbo', power_range: [379, 517], torque: [450, 500, 550], transmission: ['manual', 'automatic'], drive_type: ['rwd', 'awd'], emissions: [220, 230, 240], consumption: { urban: [12, 12.5, 13], extra_urban: [8.5, 9, 9.5], combined: [10.5, 11, 11.5] }, eco_label: ['G', 'H'], euro_standard: 'EURO 6' },
                { displacement: '3.8', fuel_type: 'TwinTurbo', power_range: [493, 640], torque: [550, 600, 650], transmission: ['manual', 'automatic'], drive_type: ['rwd', 'awd'], emissions: [260, 270, 280], consumption: { urban: [15, 15.5, 16], extra_urban: [10.5, 11, 11.5], combined: [13, 13.5, 14] }, eco_label: ['H', 'I'], euro_standard: 'EURO 6' },
                { displacement: '4.0', fuel_type: 'TwinTurbo', power_range: [550, 640], torque: [600, 650, 700], transmission: ['manual', 'automatic'], drive_type: ['rwd', 'awd'], emissions: [280, 290, 300], consumption: { urban: [16, 16.5, 17], extra_urban: [11.5, 12, 12.5], combined: [14, 14.5, 15] }, eco_label: ['I', 'J'], euro_standard: 'EURO 6' }
            ]
        }
    }
};

// Generar archivos con datos específicos
Object.entries(brandSpecs).forEach(([brand, models]) => {
    const output = {};
    output[brand] = {};

    Object.entries(models).forEach(([modelName, modelData]) => {
        const generations = [];

        // Generar 2 generaciones por modelo
        for (let i = 0; i < 2; i++) {
            const startYear = 2000 + (i * 8);
            const endYear = startYear + 7;

            const gen = {
                name: 'Mk' + (i + 1),
                years: { start: startYear, end: endYear },
                type_codes: ['A' + (i + 1)],
                platforms: ['Platform A' + (i + 1)],
                engines: modelData.engines,
                trims: ['Base', 'Sport', 'Luxury', 'S-Line']
            };

            generations.push(gen);
        }

        output[brand][modelName] = {
            name: modelName,
            description: brand + ' ' + modelName + ' is a vehicle model from ' + brand,
            generations: generations
        };
    });

    const fileName = brand.replace(/ /g, '_').toLowerCase() + '.js';
    const filePath = 'database/json/' + fileName;
    fs.writeFileSync(filePath, 'export default ' + JSON.stringify(output, null, 2) + ';');
    console.log('Updated ' + filePath);
});

console.log('\nDone!');
