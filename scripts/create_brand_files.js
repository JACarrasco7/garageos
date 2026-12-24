import fs from 'fs';

const brands = ['BMW', 'Mercedes-Benz', 'Audi', 'Ford', 'Opel', 'Skoda', 'Toyota', 'Honda', 'Nissan', 'Mazda', 'Hyundai', 'Kia', 'Mitsubishi', 'Subaru', 'Volvo', 'Lexus', 'Jaguar', 'Land Rover', 'Fiat', 'Alfa Romeo', 'Lancia', 'Citroen', 'DS', 'Suzuki', 'Chevrolet', 'Chrysler', 'Dodge', 'Ram', 'Tesla', 'Porsche'];

const genericSpecs = {
    torque: {Petrol: [175, 200, 220], Diesel: [250, 280, 310], TSI: [200, 220, 250], TDI: [250, 280, 310], TFSI: [320, 350, 380], FSI: [150, 170, 190], SDI: [120, 140, 160], Electric: [300, 350, 400], Hybrid: [250, 280, 310]},
    transmission: {Petrol: ['manual', 'automatic'], Diesel: ['manual'], TSI: ['manual', 'dsg'], TDI: ['manual', 'dsg'], TFSI: ['manual', 'dsg', 'automatic'], FSI: ['manual'], SDI: ['manual'], Electric: ['automatic'], Hybrid: ['automatic']},
    drive_type: {Petrol: ['fwd'], Diesel: ['fwd'], TSI: ['fwd'], TDI: ['fwd'], TFSI: ['fwd', 'awd'], FSI: ['fwd'], SDI: ['fwd'], Electric: ['fwd'], Hybrid: ['fwd']},
    doors: 5,
    seats: 5
};

const brandModels = {
    'BMW': ['3 Series', '5 Series', 'X3', 'X5', 'X1'],
    'Mercedes-Benz': ['C-Class', 'E-Class', 'GLC', 'GLE', 'CLA'],
    'Audi': ['A3', 'A4', 'Q5', 'Q7', 'A6'],
    'Ford': ['Focus', 'Mustang', 'Explorer', 'Escape', 'F-150'],
    'Opel': ['Corsa', 'Astra', 'Mokka', 'Insignia', 'Vectra'],
    'Skoda': ['Octavia', 'Superb', 'Kodiaq', 'Fabia', 'Rapid'],
    'Toyota': ['Corolla', 'Camry', 'RAV4', 'Prius', 'Yaris'],
    'Honda': ['Civic', 'Accord', 'CR-V', 'Jazz', 'HR-V'],
    'Nissan': ['Qashqai', 'X-Trail', 'Micra', 'Leaf', 'Patrol'],
    'Mazda': ['Mazda3', 'Mazda6', 'CX-5', 'CX-30', 'MX-5'],
    'Hyundai': ['i30', 'i40', 'Tucson', 'Santa Fe', 'Kona'],
    'Kia': ['Ceed', 'Optima', 'Sportage', 'Sorento', 'Niro'],
    'Mitsubishi': ['Lancer', 'Outlander', 'Pajero', 'ASX', 'Eclipse'],
    'Subaru': ['Impreza', 'Outback', 'Forester', 'Legacy', 'WRX'],
    'Volvo': ['XC40', 'XC60', 'XC90', 'S60', 'V60'],
    'Lexus': ['IS', 'ES', 'RX', 'NX', 'LC'],
    'Jaguar': ['XE', 'XF', 'F-PACE', 'I-PACE', 'E-PACE'],
    'Land Rover': ['Range Rover', 'Discovery', 'Defender', 'Sport', 'Velar'],
    'Fiat': ['500', 'Panda', 'Tipo', 'Doblò', 'Multipla'],
    'Alfa Romeo': ['Giulia', 'Stelvio', '4C', 'Giulietta', 'Brera'],
    'Lancia': ['Ypsilon', 'Delta', 'Stratos', 'Fulvia', 'Thesis'],
    'Citroen': ['C3', 'C4', 'C5', 'C3 Aircross', 'Berlingo'],
    'DS': ['DS3', 'DS4', 'DS7', 'DS9', 'Crossback'],
    'Suzuki': ['Swift', 'Vitara', 'Celerio', 'Baleno', 'S-Cross'],
    'Chevrolet': ['Spark', 'Aveo', 'Malibu', 'Equinox', 'Traverse'],
    'Chrysler': ['300', 'Pacifica', 'Aspen', 'Town & Country', 'Voyager'],
    'Dodge': ['Dart', 'Charger', 'Challenger', 'Durango', 'Grand Caravan'],
    'Ram': ['1500', '2500', '3500', 'ProMaster', 'Promaster City'],
    'Tesla': ['Model 3', 'Model S', 'Model X', 'Model Y', 'Cybertruck'],
    'Porsche': ['911', 'Cayenne', 'Macan', 'Panamera', 'Taycan']
};

function createBrandFile(brand) {
    const models = brandModels[brand] || ['Model'];
    const brandData = {};

    models.forEach(model => {
        brandData[model] = {
            name: model,
            description: brand + ' ' + model + ' is a vehicle model from ' + brand,
            generations: [
                {
                    name: 'Mk1',
                    years: { start: 2000, end: 2010 },
                    type_codes: ['A1'],
                    platforms: ['Platform A'],
                    engines: [
                        {
                            displacement: '1.6',
                            fuel_type: 'Petrol',
                            power_range: [100, 130],
                            torque: genericSpecs.torque.Petrol,
                            transmission: genericSpecs.transmission.Petrol,
                            drive_type: genericSpecs.drive_type.Petrol,
                            emissions: [140, 150, 160],
                            consumption: {
                                urban: [6, 6.5, 7],
                                extra_urban: [4, 4.5, 5],
                                combined: [5, 5.5, 6]
                            },
                            eco_label: ['C', 'D'],
                            euro_standard: 'EURO 5'
                        },
                        {
                            displacement: '1.9',
                            fuel_type: 'Diesel',
                            power_range: [90, 120],
                            torque: genericSpecs.torque.Diesel,
                            transmission: genericSpecs.transmission.Diesel,
                            drive_type: genericSpecs.drive_type.Diesel,
                            emissions: [120, 130, 140],
                            consumption: {
                                urban: [5, 5.5, 6],
                                extra_urban: [3.5, 4, 4.5],
                                combined: [4.2, 4.6, 5]
                            },
                            eco_label: ['B', 'C'],
                            euro_standard: 'EURO 6'
                        }
                    ],
                    trims: ['Base', 'Sport', 'Luxury']
                }
            ]
        };
    });

    return { [brand]: brandData };
}

brands.forEach(brand => {
    const fileName = brand.replace(/ /g, '_').toLowerCase() + '.js';
    const brandFile = 'database/json/' + fileName;
    const data = createBrandFile(brand);
    const content = 'export default ' + JSON.stringify(data, null, 2) + ';';
    fs.writeFileSync(brandFile, content);
    console.log('Created ' + brandFile);
});

console.log('\nCreated ' + brands.length + ' brand files');
