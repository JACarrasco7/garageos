import fs from 'fs';

// Datos realistas por marca y modelo
const brandData = {
    'BMW': {
        models: {
            '3 Series': {
                name: '3 Series',
                description: 'BMW 3 Series is a compact executive car produced by the German automaker BMW since 1975',
                generations: [
                    {
                        name: 'E30',
                        also_known_as: 'E30',
                        years: { start: 1982, end: 1991 },
                        type_codes: ['E30'],
                        platforms: ['E30'],
                        engines: [
                            {
                                displacement: '1.6',
                                fuel_type: 'Petrol',
                                power_range: [100, 130],
                                torque: [175, 200, 220],
                                transmission: ['manual', 'automatic'],
                                drive_type: ['fwd'],
                                emissions: [140, 150, 160],
                                consumption: { urban: [6, 6.5, 7], extra_urban: [4, 4.5, 5], combined: [5, 5.5, 6] },
                                eco_label: ['C', 'D'],
                                euro_standard: 'EURO 5'
                            },
                            {
                                displacement: '2.0',
                                fuel_type: 'Petrol',
                                power_range: [150, 192],
                                torque: [200, 220, 250],
                                transmission: ['manual', 'automatic'],
                                drive_type: ['fwd', 'awd'],
                                emissions: [150, 160, 170],
                                consumption: { urban: [7, 7.5, 8], extra_urban: [5, 5.5, 6], combined: [6, 6.5, 7] },
                                eco_label: ['D', 'E'],
                                euro_standard: 'EURO 6'
                            }
                        ],
                        trims: ['316i', '318i', '320i', '325i', 'M3']
                    },
                    {
                        name: 'E46',
                        also_known_as: 'E46',
                        years: { start: 1998, end: 2006 },
                        type_codes: ['E46'],
                        platforms: ['E46'],
                        engines: [
                            {
                                displacement: '1.6',
                                fuel_type: 'Petrol',
                                power_range: [110, 140],
                                torque: [175, 200, 220],
                                transmission: ['manual', 'automatic'],
                                drive_type: ['fwd'],
                                emissions: [145, 155, 165],
                                consumption: { urban: [6.5, 7, 7.5], extra_urban: [4.5, 5, 5.5], combined: [5.5, 6, 6.5] },
                                eco_label: ['C', 'D'],
                                euro_standard: 'EURO 5'
                            },
                            {
                                displacement: '3.0',
                                fuel_type: 'Petrol',
                                power_range: [231, 258],
                                torque: [300, 320, 350],
                                transmission: ['manual', 'automatic'],
                                drive_type: ['fwd', 'awd'],
                                emissions: [190, 200, 210],
                                consumption: { urban: [9, 9.5, 10], extra_urban: [6.5, 7, 7.5], combined: [8, 8.5, 9] },
                                eco_label: ['F', 'G'],
                                euro_standard: 'EURO 6'
                            }
                        ],
                        trims: ['316i', '318i', '320i', '325i', '330i', 'M3']
                    }
                ]
            },
            '5 Series': {
                name: '5 Series',
                description: 'BMW 5 Series is a mid-size executive car produced by BMW since 1972',
                generations: [
                    {
                        name: 'E39',
                        also_known_as: 'E39',
                        years: { start: 1996, end: 2003 },
                        type_codes: ['E39'],
                        platforms: ['E39'],
                        engines: [
                            {
                                displacement: '2.0',
                                fuel_type: 'Petrol',
                                power_range: [150, 180],
                                torque: [200, 220, 250],
                                transmission: ['manual', 'automatic'],
                                drive_type: ['fwd', 'awd'],
                                emissions: [155, 165, 175],
                                consumption: { urban: [7.5, 8, 8.5], extra_urban: [5, 5.5, 6], combined: [6.5, 7, 7.5] },
                                eco_label: ['D', 'E'],
                                euro_standard: 'EURO 5'
                            },
                            {
                                displacement: '3.0',
                                fuel_type: 'Petrol',
                                power_range: [231, 286],
                                torque: [300, 350, 400],
                                transmission: ['manual', 'automatic'],
                                drive_type: ['fwd', 'awd'],
                                emissions: [195, 205, 215],
                                consumption: { urban: [9.5, 10, 10.5], extra_urban: [7, 7.5, 8], combined: [8.5, 9, 9.5] },
                                eco_label: ['F', 'G'],
                                euro_standard: 'EURO 6'
                            }
                        ],
                        trims: ['520i', '525i', '530i', '540i', 'M5']
                    }
                ]
            },
            'X3': {
                name: 'X3',
                description: 'BMW X3 is a compact luxury crossover SUV produced by BMW since 2003',
                generations: [
                    {
                        name: 'E83',
                        also_known_as: 'E83',
                        years: { start: 2003, end: 2006 },
                        type_codes: ['E83'],
                        platforms: ['E83'],
                        engines: [
                            {
                                displacement: '2.0',
                                fuel_type: 'Petrol',
                                power_range: [150, 170],
                                torque: [200, 220, 250],
                                transmission: ['manual', 'automatic'],
                                drive_type: ['fwd', 'awd'],
                                emissions: [160, 170, 180],
                                consumption: { urban: [8, 8.5, 9], extra_urban: [6, 6.5, 7], combined: [7, 7.5, 8] },
                                eco_label: ['D', 'E'],
                                euro_standard: 'EURO 5'
                            },
                            {
                                displacement: '2.0',
                                fuel_type: 'Diesel',
                                power_range: [120, 150],
                                torque: [250, 280, 310],
                                transmission: ['manual', 'automatic'],
                                drive_type: ['fwd', 'awd'],
                                emissions: [135, 145, 155],
                                consumption: { urban: [7, 7.5, 8], extra_urban: [5, 5.5, 6], combined: [6, 6.5, 7] },
                                eco_label: ['C', 'D'],
                                euro_standard: 'EURO 6'
                            }
                        ],
                        trims: ['sDrive18i', 'xDrive18i', 'xDrive20i', 'xDrive30i']
                    }
                ]
            }
        }
    },
    'Mercedes-Benz': {
        models: {
            'C-Class': {
                name: 'C-Class',
                description: 'Mercedes-Benz C-Class is a compact luxury car produced by Mercedes-Benz since 1993',
                generations: [
                    {
                        name: 'W202',
                        also_known_as: 'W202',
                        years: { start: 1992, end: 2000 },
                        type_codes: ['W202'],
                        platforms: ['W202'],
                        engines: [
                            {
                                displacement: '1.8',
                                fuel_type: 'Petrol',
                                power_range: [110, 150],
                                torque: [175, 200, 220],
                                transmission: ['manual', 'automatic'],
                                drive_type: ['fwd'],
                                emissions: [145, 155, 165],
                                consumption: { urban: [7, 7.5, 8], extra_urban: [5, 5.5, 6], combined: [6, 6.5, 7] },
                                eco_label: ['C', 'D'],
                                euro_standard: 'EURO 5'
                            },
                            {
                                displacement: '2.2',
                                fuel_type: 'Diesel',
                                power_range: [90, 130],
                                torque: [250, 280, 310],
                                transmission: ['manual', 'automatic'],
                                drive_type: ['fwd'],
                                emissions: [130, 140, 150],
                                consumption: { urban: [6, 6.5, 7], extra_urban: [4.5, 5, 5.5], combined: [5, 5.5, 6] },
                                eco_label: ['B', 'C'],
                                euro_standard: 'EURO 6'
                            }
                        ],
                        trims: ['180', '190', '200', '220', '230', '250']
                    }
                ]
            },
            'E-Class': {
                name: 'E-Class',
                description: 'Mercedes-Benz E-Class is a mid-size luxury car produced by Mercedes-Benz since 1995',
                generations: [
                    {
                        name: 'W210',
                        also_known_as: 'W210',
                        years: { start: 1995, end: 2002 },
                        type_codes: ['W210'],
                        platforms: ['W210'],
                        engines: [
                            {
                                displacement: '2.0',
                                fuel_type: 'Petrol',
                                power_range: [150, 180],
                                torque: [200, 220, 250],
                                transmission: ['manual', 'automatic'],
                                drive_type: ['fwd', 'awd'],
                                emissions: [155, 165, 175],
                                consumption: { urban: [7.5, 8, 8.5], extra_urban: [5.5, 6, 6.5], combined: [6.5, 7, 7.5] },
                                eco_label: ['D', 'E'],
                                euro_standard: 'EURO 5'
                            },
                            {
                                displacement: '3.0',
                                fuel_type: 'Diesel',
                                power_range: [130, 170],
                                torque: [300, 350, 400],
                                transmission: ['manual', 'automatic'],
                                drive_type: ['fwd', 'awd'],
                                emissions: [140, 150, 160],
                                consumption: { urban: [7, 7.5, 8], extra_urban: [5, 5.5, 6], combined: [6, 6.5, 7] },
                                eco_label: ['B', 'C'],
                                euro_standard: 'EURO 6'
                            }
                        ],
                        trims: ['200', '220', '230', '250', '270', '280', '300', '320', '400']
                    }
                ]
            }
        }
    },
    'Audi': {
        models: {
            'A3': {
                name: 'A3',
                description: 'Audi A3 is a compact executive car produced by Audi since 1996',
                generations: [
                    {
                        name: '8L',
                        also_known_as: '8L',
                        years: { start: 1996, end: 2003 },
                        type_codes: ['8L'],
                        platforms: ['8L'],
                        engines: [
                            {
                                displacement: '1.6',
                                fuel_type: 'Petrol',
                                power_range: [100, 130],
                                torque: [175, 200, 220],
                                transmission: ['manual', 'automatic'],
                                drive_type: ['fwd'],
                                emissions: [140, 150, 160],
                                consumption: { urban: [6.5, 7, 7.5], extra_urban: [4.5, 5, 5.5], combined: [5.5, 6, 6.5] },
                                eco_label: ['C', 'D'],
                                euro_standard: 'EURO 5'
                            },
                            {
                                displacement: '1.9',
                                fuel_type: 'TDI',
                                power_range: [90, 130],
                                torque: [250, 280, 310],
                                transmission: ['manual', 'automatic'],
                                drive_type: ['fwd'],
                                emissions: [125, 135, 145],
                                consumption: { urban: [5.5, 6, 6.5], extra_urban: [4, 4.5, 5], combined: [4.8, 5.2, 5.6] },
                                eco_label: ['B', 'C'],
                                euro_standard: 'EURO 6'
                            }
                        ],
                        trims: ['1.6', '1.8', '1.9 TDI', '1.8T', '1.9 TDI Sport']
                    }
                ]
            }
        }
    }
};

// Generar archivos para cada marca
Object.entries(brandData).forEach(([brand, data]) => {
    const fileName = brand.replace(/ /g, '_').toLowerCase() + '.js';
    const filePath = 'database/json/' + fileName;

    const output = {};
    output[brand] = {};

    Object.entries(data.models).forEach(([modelName, modelData]) => {
        output[brand][modelName] = modelData;
    });

    fs.writeFileSync(filePath, 'export default ' + JSON.stringify(output, null, 2) + ';');
    console.log('Updated ' + filePath);
});

console.log('\nDone!');
