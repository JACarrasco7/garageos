import fs from 'fs';

// Datos detallados para marcas restantes
const brandData = {
    'Ford': {
        'Focus': {
            description: 'Ford Focus is a compact car produced by Ford since 1998',
            generations: [
                {
                    name: 'NA',
                    years: { start: 1998, end: 2004 },
                    type_codes: ['NA'],
                    platforms: ['CDW27'],
                    engines: [
                        { displacement: '1.6', fuel_type: 'Petrol', power_range: [100, 125], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [140, 150, 160], consumption: { urban: [6.5, 7, 7.5], extra_urban: [4.5, 5, 5.5], combined: [5.5, 6, 6.5] }, eco_label: ['C', 'D'], euro_standard: 'EURO 3', features: ['ABS', 'Power Steering', 'Climate Control', 'Electric Windows'], safety: ['Driver Airbag', 'Passenger Airbag', 'Side Airbags'], dimensions: { length: 4325, width: 1750, height: 1450, wheelbase: 2640 } },
                        { displacement: '1.8', fuel_type: 'Petrol', power_range: [125, 150], torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [150, 160, 170], consumption: { urban: [7, 7.5, 8], extra_urban: [5, 5.5, 6], combined: [6, 6.5, 7] }, eco_label: ['D', 'E'], euro_standard: 'EURO 4', features: ['ABS', 'ESP', 'Climate Control', 'Leather Seats'], safety: ['6 Airbags', 'ESP', 'Traction Control'], dimensions: { length: 4325, width: 1750, height: 1450, wheelbase: 2640 } }
                    ],
                    trims: ['1.6', '1.8', '1.6 TDD', '1.8 TDD', 'ST170', 'ST180', 'RS']
                }
            ]
        },
        'Mustang': {
            description: 'Ford Mustang is a muscle car produced by Ford since 1964',
            generations: [
                {
                    name: 'S197',
                    years: { start: 2005, end: 2014 },
                    type_codes: ['S197'],
                    platforms: ['DEW98'],
                    engines: [
                        { displacement: '4.6', fuel_type: 'V8', power_range: [300, 420], torque: [350, 400, 450], transmission: ['manual', 'automatic'], drive_type: ['rwd'], emissions: [210, 220, 230], consumption: { urban: [11, 11.5, 12], extra_urban: [8, 8.5, 9], combined: [9.5, 10, 10.5] }, eco_label: ['F', 'G'], euro_standard: 'EURO 5', features: ['ABS', 'Traction Control', 'Leather Seats', 'Sunroof', 'Performance Package'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist'], dimensions: { length: 4663, width: 1883, height: 1397, wheelbase: 2715 } },
                        { displacement: '5.0', fuel_type: 'V8', power_range: [315, 420], torque: [400, 450, 500], transmission: ['manual', 'automatic'], drive_type: ['rwd'], emissions: [220, 230, 240], consumption: { urban: [12, 12.5, 13], extra_urban: [9, 9.5, 10], combined: [10.5, 11, 11.5] }, eco_label: ['G', 'H'], euro_standard: 'EURO 5', features: ['ABS', 'Traction Control', 'Leather Seats', 'Sunroof', 'Performance Package', 'Brembo Brakes'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Stability Control'], dimensions: { length: 4663, width: 1883, height: 1397, wheelbase: 2715 } }
                    ],
                    trims: ['V6', 'GT', 'GT500', 'EcoBoost', 'Mach 1']
                }
            ]
        }
    },
    'Toyota': {
        'Corolla': {
            description: 'Toyota Corolla is a compact car produced by Toyota since 1966',
            generations: [
                {
                    name: 'E120',
                    years: { start: 2002, end: 2007 },
                    type_codes: ['E120'],
                    platforms: ['E120'],
                    engines: [
                        { displacement: '1.6', fuel_type: 'Petrol', power_range: [109, 122], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [140, 150, 160], consumption: { urban: [6.5, 7, 7.5], extra_urban: [4.5, 5, 5.5], combined: [5.5, 6, 6.5] }, eco_label: ['C', 'D'], euro_standard: 'EURO 3', features: ['ABS', 'Power Steering', 'Climate Control', 'Electric Windows'], safety: ['Driver Airbag', 'Passenger Airbag', 'Side Airbags'], dimensions: { length: 4305, width: 1725, height: 1450, wheelbase: 2600 } },
                        { displacement: '1.8', fuel_type: 'Petrol', power_range: [132, 146], torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [150, 160, 170], consumption: { urban: [7, 7.5, 8], extra_urban: [5, 5.5, 6], combined: [6, 6.5, 7] }, eco_label: ['D', 'E'], euro_standard: 'EURO 4', features: ['ABS', 'ESP', 'Climate Control', 'Leather Seats', 'Navigation'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist'], dimensions: { length: 4305, width: 1725, height: 1450, wheelbase: 2600 } }
                    ],
                    trims: ['1.6', '1.8', '1.8 VVT-i', '1.8 Dual VVT-i', 'S', 'SE', 'XLE']
                }
            ]
        }
    },
    'Honda': {
        'Civic': {
            description: 'Honda Civic is a compact car produced by Honda since 1972',
            generations: [
                {
                    name: 'EP',
                    years: { start: 2001, end: 2005 },
                    type_codes: ['EP'],
                    platforms: ['Honda EP'],
                    engines: [
                        { displacement: '1.6', fuel_type: 'Petrol', power_range: [110, 125], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [140, 150, 160], consumption: { urban: [6.5, 7, 7.5], extra_urban: [4.5, 5, 5.5], combined: [5.5, 6, 6.5] }, eco_label: ['C', 'D'], euro_standard: 'EURO 3', features: ['ABS', 'Power Steering', 'Climate Control', 'Electric Windows'], safety: ['Driver Airbag', 'Passenger Airbag', 'Side Airbags'], dimensions: { length: 4325, width: 1750, height: 1435, wheelbase: 2620 } },
                        { displacement: '1.8', fuel_type: 'Petrol', power_range: [140, 160], torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [150, 160, 170], consumption: { urban: [7, 7.5, 8], extra_urban: [5, 5.5, 6], combined: [6, 6.5, 7] }, eco_label: ['D', 'E'], euro_standard: 'EURO 4', features: ['ABS', 'ESP', 'Climate Control', 'Leather Seats', 'Navigation'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist'], dimensions: { length: 4325, width: 1750, height: 1435, wheelbase: 2620 } }
                    ],
                    trims: ['1.6', '1.7', '1.8', '1.8 i-VTEC', 'DX', 'LX', 'EX', 'Si']
                }
            ]
        }
    },
    'Nissan': {
        'Qashqai': {
            description: 'Nissan Qashqai is a compact crossover SUV produced by Nissan since 2006',
            generations: [
                {
                    name: 'J10',
                    years: { start: 2006, end: 2013 },
                    type_codes: ['J10'],
                    platforms: ['CMF-C'],
                    engines: [
                        { displacement: '1.5', fuel_type: 'Petrol', power_range: [100, 115], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [140, 150, 160], consumption: { urban: [7, 7.5, 8], extra_urban: [5, 5.5, 6], combined: [6, 6.5, 7] }, eco_label: ['C', 'D'], euro_standard: 'EURO 4', features: ['ABS', 'ESP', 'Climate Control', 'Electric Windows', 'Hill Descent Control'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Hill Start Assist'], dimensions: { length: 4375, width: 1795, height: 1610, wheelbase: 2640 } },
                        { displacement: '1.5', fuel_type: 'Diesel', power_range: [105, 130], torque: [250, 280, 310], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [125, 135, 145], consumption: { urban: [6, 6.5, 7], extra_urban: [4, 4.5, 5], combined: [5, 5.5, 6] }, eco_label: ['B', 'C'], euro_standard: 'EURO 5', features: ['ABS', 'ESP', 'Climate Control', 'Navigation', 'Hill Descent Control'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Hill Start Assist', 'Parking Sensors'], dimensions: { length: 4375, width: 1795, height: 1610, wheelbase: 2640 } }
                    ],
                    trims: ['1.5', '1.6', '1.5 dCi', '2.0', '2.0 dCi', 'S', 'SE', 'TE', 'GT']
                }
            ]
        }
    },
    'Mazda': {
        'Mazda3': {
            description: 'Mazda3 is a compact car produced by Mazda since 2003',
            generations: [
                {
                    name: 'CK',
                    years: { start: 2003, end: 2008 },
                    type_codes: ['CK'],
                    platforms: ['CKF'],
                    engines: [
                        { displacement: '1.6', fuel_type: 'Petrol', power_range: [105, 120], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [140, 150, 160], consumption: { urban: [6.5, 7, 7.5], extra_urban: [4.5, 5, 5.5], combined: [5.5, 6, 6.5] }, eco_label: ['C', 'D'], euro_standard: 'EURO 4', features: ['ABS', 'ESP', 'Climate Control', 'Electric Windows'], safety: ['Driver Airbag', 'Passenger Airbag', 'Side Airbags'], dimensions: { length: 4425, width: 1775, height: 1455, wheelbase: 2640 } },
                        { displacement: '2.0', fuel_type: 'Petrol', power_range: [144, 170], torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [150, 160, 170], consumption: { urban: [7.5, 8, 8.5], extra_urban: [5.5, 6, 6.5], combined: [6.5, 7, 7.5] }, eco_label: ['D', 'E'], euro_standard: 'EURO 4', features: ['ABS', 'ESP', 'Climate Control', 'Leather Seats', 'Navigation'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist'], dimensions: { length: 4425, width: 1775, height: 1455, wheelbase: 2640 } }
                    ],
                    trims: ['1.6', '1.8', '2.0', '2.3', '2.0 SP23', '2.3 SP23', '2.0 Sport', '2.3 Sport', '2.0 Grand Touring', '2.3 Grand Touring']
                }
            ]
        }
    },
    'Hyundai': {
        'i30': {
            description: 'Hyundai i30 is a compact car produced by Hyundai since 2007',
            generations: [
                {
                    name: 'JD',
                    years: { start: 2007, end: 2012 },
                    type_codes: ['JD'],
                    platforms: ['JD'],
                    engines: [
                        { displacement: '1.4', fuel_type: 'Petrol', power_range: [100, 120], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [140, 150, 160], consumption: { urban: [6.5, 7, 7.5], extra_urban: [4.5, 5, 5.5], combined: [5.5, 6, 6.5] }, eco_label: ['C', 'D'], euro_standard: 'EURO 4', features: ['ABS', 'ESP', 'Climate Control', 'Electric Windows', 'Air Conditioning'], safety: ['Driver Airbag', 'Passenger Airbag', 'Side Airbags'], dimensions: { length: 4325, width: 1795, height: 1495, wheelbase: 2650 } },
                        { displacement: '1.6', fuel_type: 'Petrol', power_range: [120, 140], torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [150, 160, 170], consumption: { urban: [7, 7.5, 8], extra_urban: [5, 5.5, 6], combined: [6, 6.5, 7] }, eco_label: ['D', 'E'], euro_standard: 'EURO 4', features: ['ABS', 'ESP', 'Climate Control', 'Leather Seats', 'Navigation'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist'], dimensions: { length: 4325, width: 1795, height: 1495, wheelbase: 2650 } },
                        { displacement: '1.6', fuel_type: 'Diesel', power_range: [110, 130], torque: [250, 280, 310], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [130, 140, 150], consumption: { urban: [6, 6.5, 7], extra_urban: [4, 4.5, 5], combined: [5, 5.5, 6] }, eco_label: ['B', 'C'], euro_standard: 'EURO 5', features: ['ABS', 'ESP', 'Climate Control', 'Navigation', 'Diesel Particulate Filter'], safety: ['6 Airbags', 'ESP', 'Traction Control', 'Brake Assist', 'Diesel Particulate Filter'], dimensions: { length: 4325, width: 1795, height: 1495, wheelbase: 2650 } }
                    ],
                    trims: ['1.4', '1.6', '1.6 CRDi', '1.4 T-GDi', '1.6 T-GDi', 'Comfort', 'Trekker', 'Active', 'Premium']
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
