import fs from 'fs';

// Datos detallados por marca y modelo con información realista
const brandData = {
    'BMW': {
        '3 Series': {
            description: 'BMW 3 Series is a compact executive car produced by the German automaker BMW since 1975',
            generations: [
                {
                    name: 'E30',
                    years: { start: 1982, end: 1991 },
                    type_codes: ['E30'],
                    platforms: ['E30'],
                    engines: [
                        { displacement: '1.6', fuel_type: 'Petrol', power_range: [100, 130], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['rwd'], emissions: [140, 150, 160], consumption: { urban: [6, 6.5, 7], extra_urban: [4, 4.5, 5], combined: [5, 5.5, 6] }, eco_label: ['C', 'D'], euro_standard: 'EURO 1', features: ['ABS', 'Power Steering', 'Central Locking'], safety: ['Driver Airbag', 'Passenger Airbag', 'Side Airbags'], dimensions: { length: 4325, width: 1645, height: 1380, wheelbase: 2570 } },
                        { displacement: '2.0', fuel_type: 'Petrol', power_range: [150, 192], torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['rwd'], emissions: [150, 160, 170], consumption: { urban: [7, 7.5, 8], extra_urban: [5, 5.5, 6], combined: [6, 6.5, 7] }, eco_label: ['D', 'E'], euro_standard: 'EURO 2', features: ['ABS', 'Power Steering', 'Climate Control', 'Electric Windows'], safety: ['Driver Airbag', 'Passenger Airbag', 'Side Airbags', 'Traction Control'], dimensions: { length: 4325, width: 1645, height: 1380, wheelbase: 2570 } }
                    ],
                    trims: ['316i', '318i', '320i', '325i', 'M3']
                },
                {
                    name: 'E46',
                    years: { start: 1998, end: 2006 },
                    type_codes: ['E46'],
                    platforms: ['E46'],
                    engines: [
                        { displacement: '1.8', fuel_type: 'Petrol', power_range: [118, 143], torque: [180, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['rwd'], emissions: [145, 155, 165], consumption: { urban: [6.5, 7, 7.5], extra_urban: [4.5, 5, 5.5], combined: [5.5, 6, 6.5] }, eco_label: ['C', 'D'], euro_standard: 'EURO 4', features: ['ABS', 'ESP', 'Climate Control', 'Cruise Control', 'Leather Seats'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist'], dimensions: { length: 4471, width: 1739, height: 1415, wheelbase: 2725 } },
                        { displacement: '2.0', fuel_type: 'Diesel', power_range: [136, 150], torque: [280, 300, 320], transmission: ['manual', 'automatic'], drive_type: ['rwd', 'xDrive'], emissions: [130, 140, 150], consumption: { urban: [5.5, 6, 6.5], extra_urban: [4, 4.5, 5], combined: [4.8, 5.2, 5.6] }, eco_label: ['B', 'C'], euro_standard: 'EURO 4', features: ['ABS', 'ESP', 'Climate Control', 'Cruise Control', 'Navigation'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Parking Sensors'], dimensions: { length: 4471, width: 1739, height: 1415, wheelbase: 2725 } }
                    ],
                    trims: ['318i', '320i', '320d', '330i', 'M3']
                }
            ]
        },
        '5 Series': {
            description: 'BMW 5 Series is a mid-size executive car produced by BMW since 1972',
            generations: [
                {
                    name: 'E39',
                    years: { start: 1996, end: 2003 },
                    type_codes: ['E39'],
                    platforms: ['E39'],
                    engines: [
                        { displacement: '2.0', fuel_type: 'Petrol', power_range: [150, 180], torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['rwd'], emissions: [155, 165, 175], consumption: { urban: [7.5, 8, 8.5], extra_urban: [5.5, 6, 6.5], combined: [6.5, 7, 7.5] }, eco_label: ['D', 'E'], euro_standard: 'EURO 3', features: ['ABS', 'ESP', 'Climate Control', 'Leather Seats', 'Sunroof'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist'], dimensions: { length: 4775, width: 1800, height: 1435, wheelbase: 2830 } },
                        { displacement: '3.0', fuel_type: 'Diesel', power_range: [184, 218], torque: [390, 410, 430], transmission: ['manual', 'automatic'], drive_type: ['rwd'], emissions: [145, 155, 165], consumption: { urban: [7, 7.5, 8], extra_urban: [5, 5.5, 6], combined: [6, 6.5, 7] }, eco_label: ['C', 'D'], euro_standard: 'EURO 4', features: ['ABS', 'ESP', 'Climate Control', 'Navigation', 'Adaptive Cruise Control'], safety: ['8 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Parking Sensors'], dimensions: { length: 4775, width: 1800, height: 1435, wheelbase: 2830 } }
                    ],
                    trims: ['520i', '525i', '530d', '540i', 'M5']
                }
            ]
        }
    },
    'Mercedes-Benz': {
        'C-Class': {
            description: 'Mercedes-Benz C-Class is a compact executive car produced by Mercedes-Benz since 1993',
            generations: [
                {
                    name: 'W202',
                    years: { start: 1993, end: 2000 },
                    type_codes: ['W202'],
                    platforms: ['W202'],
                    engines: [
                        { displacement: '1.8', fuel_type: 'Petrol', power_range: [110, 150], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['rwd'], emissions: [145, 155, 165], consumption: { urban: [7, 7.5, 8], extra_urban: [5, 5.5, 6], combined: [6, 6.5, 7] }, eco_label: ['C', 'D'], euro_standard: 'EURO 2', features: ['ABS', 'Power Steering', 'Climate Control', 'Electric Windows'], safety: ['Driver Airbag', 'Passenger Airbag', 'Side Airbags'], dimensions: { length: 4487, width: 1720, height: 1414, wheelbase: 2690 } },
                        { displacement: '2.2', fuel_type: 'Diesel', power_range: [90, 130], torque: [250, 280, 310], transmission: ['manual', 'automatic'], drive_type: ['rwd'], emissions: [130, 140, 150], consumption: { urban: [6, 6.5, 7], extra_urban: [4.5, 5, 5.5], combined: [5, 5.5, 6] }, eco_label: ['B', 'C'], euro_standard: 'EURO 3', features: ['ABS', 'ESP', 'Climate Control', 'Cruise Control'], safety: ['6 Airbags', 'ESP', 'Traction Control'], dimensions: { length: 4487, width: 1720, height: 1414, wheelbase: 2690 } }
                    ],
                    trims: ['C180', 'C200', 'C220', 'C250', 'C36 AMG']
                },
                {
                    name: 'W203',
                    years: { start: 2000, end: 2007 },
                    type_codes: ['W203'],
                    platforms: ['W203'],
                    engines: [
                        { displacement: '1.8', fuel_type: 'Petrol', power_range: [143, 163], torque: [220, 240, 250], transmission: ['manual', 'automatic'], drive_type: ['rwd'], emissions: [150, 160, 170], consumption: { urban: [7.5, 8, 8.5], extra_urban: [5, 5.5, 6], combined: [6, 6.5, 7] }, eco_label: ['D', 'E'], euro_standard: 'EURO 4', features: ['ABS', 'ESP', 'Climate Control', 'Navigation', 'Leather Seats'], safety: ['8 Airbags', 'ESP', 'Traction Control', 'Brake Assist'], dimensions: { length: 4526, width: 1728, height: 1426, wheelbase: 2715 } },
                        { displacement: '2.1', fuel_type: 'Diesel', power_range: [143, 170], torque: [315, 340, 360], transmission: ['manual', 'automatic'], drive_type: ['rwd', '4Matic'], emissions: [135, 145, 155], consumption: { urban: [6.5, 7, 7.5], extra_urban: [4.5, 5, 5.5], combined: [5.5, 6, 6.5] }, eco_label: ['C', 'D'], euro_standard: 'EURO 4', features: ['ABS', 'ESP', 'Climate Control', 'Navigation', 'Adaptive Cruise Control'], safety: ['8 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Parking Sensors'], dimensions: { length: 4526, width: 1728, height: 1426, wheelbase: 2715 } }
                    ],
                    trims: ['C180', 'C200', 'C220 CDI', 'C320', 'C55 AMG']
                }
            ]
        }
    },
    'Audi': {
        'A3': {
            description: 'Audi A3 is a compact executive car produced by Audi since 1996',
            generations: [
                {
                    name: '8L',
                    years: { start: 1996, end: 2003 },
                    type_codes: ['8L'],
                    platforms: ['PQ34'],
                    engines: [
                        { displacement: '1.6', fuel_type: 'Petrol', power_range: [100, 130], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [140, 150, 160], consumption: { urban: [6.5, 7, 7.5], extra_urban: [4.5, 5, 5.5], combined: [5.5, 6, 6.5] }, eco_label: ['C', 'D'], euro_standard: 'EURO 3', features: ['ABS', 'Power Steering', 'Climate Control', 'Electric Windows'], safety: ['Driver Airbag', 'Passenger Airbag', 'Side Airbags'], dimensions: { length: 4152, width: 1735, height: 1423, wheelbase: 2513 } },
                        { displacement: '1.9', fuel_type: 'TDI', power_range: [90, 130], torque: [250, 280, 310], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [125, 135, 145], consumption: { urban: [5.5, 6, 6.5], extra_urban: [4, 4.5, 5], combined: [4.8, 5.2, 5.6] }, eco_label: ['B', 'C'], euro_standard: 'EURO 4', features: ['ABS', 'ESP', 'Climate Control', 'Cruise Control'], safety: ['6 Airbags', 'ESP', 'Traction Control'], dimensions: { length: 4152, width: 1735, height: 1423, wheelbase: 2513 } }
                    ],
                    trims: ['1.6', '1.8', '1.9 TDI', '1.8T', 'S3']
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
