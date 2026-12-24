import fs from 'fs';

// Datos realistas por marca con especificaciones específicas
const brandSpecs = {
    'BMW': {
        '3 Series': {
            engines: [
                { displacement: '1.6', fuel_type: 'Petrol', power_range: [100, 130], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [140, 150, 160], consumption: { urban: [6, 6.5, 7], extra_urban: [4, 4.5, 5], combined: [5, 5.5, 6] }, eco_label: ['C', 'D'], euro_standard: 'EURO 5' },
                { displacement: '2.0', fuel_type: 'Petrol', power_range: [150, 192], torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['fwd', 'awd'], emissions: [150, 160, 170], consumption: { urban: [7, 7.5, 8], extra_urban: [5, 5.5, 6], combined: [6, 6.5, 7] }, eco_label: ['D', 'E'], euro_standard: 'EURO 6' },
                { displacement: '3.0', fuel_type: 'Petrol', power_range: [231, 306], torque: [300, 350, 400], transmission: ['manual', 'automatic'], drive_type: ['fwd', 'awd'], emissions: [190, 200, 210], consumption: { urban: [9, 9.5, 10], extra_urban: [6.5, 7, 7.5], combined: [8, 8.5, 9] }, eco_label: ['F', 'G'], euro_standard: 'EURO 6' }
            ]
        },
        '5 Series': {
            engines: [
                { displacement: '2.0', fuel_type: 'Petrol', power_range: [150, 180], torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['fwd', 'awd'], emissions: [155, 165, 175], consumption: { urban: [7.5, 8, 8.5], extra_urban: [5.5, 6, 6.5], combined: [6.5, 7, 7.5] }, eco_label: ['D', 'E'], euro_standard: 'EURO 5' },
                { displacement: '3.0', fuel_type: 'Petrol', power_range: [231, 286], torque: [300, 350, 400], transmission: ['manual', 'automatic'], drive_type: ['fwd', 'awd'], emissions: [195, 205, 215], consumption: { urban: [9.5, 10, 10.5], extra_urban: [7, 7.5, 8], combined: [8.5, 9, 9.5] }, eco_label: ['F', 'G'], euro_standard: 'EURO 6' },
                { displacement: '2.0', fuel_type: 'Diesel', power_range: [120, 190], torque: [250, 280, 310], transmission: ['manual', 'automatic'], drive_type: ['fwd', 'awd'], emissions: [130, 140, 150], consumption: { urban: [6, 6.5, 7], extra_urban: [4.5, 5, 5.5], combined: [5, 5.5, 6] }, eco_label: ['B', 'C'], euro_standard: 'EURO 6' }
            ]
        },
        'X3': {
            engines: [
                { displacement: '2.0', fuel_type: 'Petrol', power_range: [150, 170], torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['fwd', 'awd'], emissions: [160, 170, 180], consumption: { urban: [8, 8.5, 9], extra_urban: [6, 6.5, 7], combined: [7, 7.5, 8] }, eco_label: ['D', 'E'], euro_standard: 'EURO 5' },
                { displacement: '2.0', fuel_type: 'Diesel', power_range: [120, 150], torque: [250, 280, 310], transmission: ['manual', 'automatic'], drive_type: ['fwd', 'awd'], emissions: [135, 145, 155], consumption: { urban: [7, 7.5, 8], extra_urban: [5, 5.5, 6], combined: [6, 6.5, 7] }, eco_label: ['C', 'D'], euro_standard: 'EURO 6' }
            ]
        }
    },
    'Mercedes-Benz': {
        'C-Class': {
            engines: [
                { displacement: '1.8', fuel_type: 'Petrol', power_range: [110, 150], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [145, 155, 165], consumption: { urban: [7, 7.5, 8], extra_urban: [5, 5.5, 6], combined: [6, 6.5, 7] }, eco_label: ['C', 'D'], euro_standard: 'EURO 5' },
                { displacement: '2.2', fuel_type: 'Diesel', power_range: [90, 130], torque: [250, 280, 310], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [130, 140, 150], consumption: { urban: [6, 6.5, 7], extra_urban: [4.5, 5, 5.5], combined: [5, 5.5, 6] }, eco_label: ['B', 'C'], euro_standard: 'EURO 6' },
                { displacement: '3.0', fuel_type: 'Petrol', power_range: [258, 362], torque: [350, 400, 450], transmission: ['automatic'], drive_type: ['awd'], emissions: [200, 210, 220], consumption: { urban: [10, 10.5, 11], extra_urban: [7.5, 8, 8.5], combined: [9, 9.5, 10] }, eco_label: ['F', 'G'], euro_standard: 'EURO 6' }
            ]
        },
        'E-Class': {
            engines: [
                { displacement: '2.0', fuel_type: 'Petrol', power_range: [150, 180], torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['fwd', 'awd'], emissions: [155, 165, 175], consumption: { urban: [7.5, 8, 8.5], extra_urban: [5.5, 6, 6.5], combined: [6.5, 7, 7.5] }, eco_label: ['D', 'E'], euro_standard: 'EURO 5' },
                { displacement: '3.0', fuel_type: 'Diesel', power_range: [130, 170], torque: [300, 350, 400], transmission: ['manual', 'automatic'], drive_type: ['fwd', 'awd'], emissions: [140, 150, 160], consumption: { urban: [7, 7.5, 8], extra_urban: [5, 5.5, 6], combined: [6, 6.5, 7] }, eco_label: ['B', 'C'], euro_standard: 'EURO 6' },
                { displacement: '4.0', fuel_type: 'Petrol', power_range: [333, 435], torque: [450, 500, 550], transmission: ['automatic'], drive_type: ['awd'], emissions: [230, 240, 250], consumption: { urban: [12, 12.5, 13], extra_urban: [9, 9.5, 10], combined: [10.5, 11, 11.5] }, eco_label: ['G', 'H'], euro_standard: 'EURO 6' }
            ]
        }
    },
    'Audi': {
        'A3': {
            engines: [
                { displacement: '1.6', fuel_type: 'Petrol', power_range: [100, 130], torque: [175, 200, 220], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [140, 150, 160], consumption: { urban: [6.5, 7, 7.5], extra_urban: [4.5, 5, 5.5], combined: [5.5, 6, 6.5] }, eco_label: ['C', 'D'], euro_standard: 'EURO 5' },
                { displacement: '1.9', fuel_type: 'TDI', power_range: [90, 130], torque: [250, 280, 310], transmission: ['manual', 'automatic'], drive_type: ['fwd'], emissions: [125, 135, 145], consumption: { urban: [5.5, 6, 6.5], extra_urban: [4, 4.5, 5], combined: [4.8, 5.2, 5.6] }, eco_label: ['B', 'C'], euro_standard: 'EURO 6' },
                { displacement: '2.0', fuel_type: 'TFSI', power_range: [190, 220], torque: [320, 350, 380], transmission: ['manual', 'automatic'], drive_type: ['fwd', 'quattro'], emissions: [165, 175, 185], consumption: { urban: [8, 8.5, 9], extra_urban: [6, 6.5, 7], combined: [7, 7.5, 8] }, eco_label: ['D', 'E'], euro_standard: 'EURO 6' }
            ]
        },
        'A4': {
            engines: [
                { displacement: '2.0', fuel_type: 'Petrol', power_range: [150, 190], torque: [200, 220, 250], transmission: ['manual', 'automatic'], drive_type: ['fwd', 'quattro'], emissions: [155, 165, 175], consumption: { urban: [7.5, 8, 8.5], extra_urban: [5.5, 6, 6.5], combined: [6.5, 7, 7.5] }, eco_label: ['D', 'E'], euro_standard: 'EURO 5' },
                { displacement: '2.0', fuel_type: 'TDI', power_range: [120, 190], torque: [300, 350, 400], transmission: ['manual', 'automatic'], drive_type: ['fwd', 'quattro'], emissions: [130, 140, 150], consumption: { urban: [6, 6.5, 7], extra_urban: [4.5, 5, 5.5], combined: [5, 5.5, 6] }, eco_label: ['B', 'C'], euro_standard: 'EURO 6' }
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
