import fs from 'fs';

// Datos realistas por marca
const brands = {
    'BMW': {
        models: ['3 Series', '5 Series', 'X3', 'X5', 'X1'],
        baseYears: { start: 2000, end: 2024 }
    },
    'Mercedes-Benz': {
        models: ['C-Class', 'E-Class', 'GLC', 'GLE', 'CLA'],
        baseYears: { start: 1995, end: 2024 }
    },
    'Audi': {
        models: ['A3', 'A4', 'Q5', 'Q7', 'A6'],
        baseYears: { start: 1995, end: 2024 }
    },
    'Ford': {
        models: ['Focus', 'Mustang', 'Explorer', 'Escape', 'F-150'],
        baseYears: { start: 1998, end: 2024 }
    },
    'Opel': {
        models: ['Corsa', 'Astra', 'Mokka', 'Insignia', 'Vectra'],
        baseYears: { start: 1982, end: 2024 }
    },
    'Skoda': {
        models: ['Octavia', 'Superb', 'Kodiaq', 'Fabia', 'Rapid'],
        baseYears: { start: 1996, end: 2024 }
    },
    'Toyota': {
        models: ['Corolla', 'Camry', 'RAV4', 'Prius', 'Yaris'],
        baseYears: { start: 1999, end: 2024 }
    },
    'Honda': {
        models: ['Civic', 'Accord', 'CR-V', 'Jazz', 'HR-V'],
        baseYears: { start: 1972, end: 2024 }
    },
    'Nissan': {
        models: ['Qashqai', 'X-Trail', 'Micra', 'Leaf', 'Patrol'],
        baseYears: { start: 1983, end: 2024 }
    },
    'Mazda': {
        models: ['Mazda3', 'Mazda6', 'CX-5', 'CX-30', 'MX-5'],
        baseYears: { start: 1998, end: 2024 }
    },
    'Hyundai': {
        models: ['i30', 'i40', 'Tucson', 'Santa Fe', 'Kona'],
        baseYears: { start: 2001, end: 2024 }
    },
    'Kia': {
        models: ['Ceed', 'Optima', 'Sportage', 'Sorento', 'Niro'],
        baseYears: { start: 1997, end: 2024 }
    },
    'Mitsubishi': {
        models: ['Lancer', 'Outlander', 'Pajero', 'ASX', 'Eclipse'],
        baseYears: { start: 1972, end: 2024 }
    },
    'Subaru': {
        models: ['Impreza', 'Outback', 'Forester', 'Legacy', 'WRX'],
        baseYears: { start: 1992, end: 2024 }
    },
    'Volvo': {
        models: ['XC40', 'XC60', 'XC90', 'S60', 'V60'],
        baseYears: { start: 1998, end: 2024 }
    },
    'Lexus': {
        models: ['IS', 'ES', 'RX', 'NX', 'LC'],
        baseYears: { start: 1989, end: 2024 }
    },
    'Jaguar': {
        models: ['XE', 'XF', 'F-PACE', 'I-PACE', 'E-PACE'],
        baseYears: { start: 1995, end: 2024 }
    },
    'Land Rover': {
        models: ['Range Rover', 'Discovery', 'Defender', 'Sport', 'Velar'],
        baseYears: { start: 1948, end: 2024 }
    },
    'Fiat': {
        models: ['500', 'Panda', 'Tipo', 'Doblò', 'Multipla'],
        baseYears: { start: 1957, end: 2024 }
    },
    'Alfa Romeo': {
        models: ['Giulia', 'Stelvio', '4C', 'Giulietta', 'Brera'],
        baseYears: { start: 1910, end: 2024 }
    },
    'Lancia': {
        models: ['Ypsilon', 'Delta', 'Stratos', 'Fulvia', 'Thesis'],
        baseYears: { start: 1906, end: 2024 }
    },
    'Citroen': {
        models: ['C3', 'C4', 'C5', 'C3 Aircross', 'Berlingo'],
        baseYears: { start: 1919, end: 2024 }
    },
    'DS': {
        models: ['DS3', 'DS4', 'DS7', 'DS9', 'Crossback'],
        baseYears: { start: 2009, end: 2024 }
    },
    'Suzuki': {
        models: ['Swift', 'Vitara', 'Celerio', 'Baleno', 'S-Cross'],
        baseYears: { start: 1955, end: 2024 }
    },
    'Chevrolet': {
        models: ['Spark', 'Aveo', 'Malibu', 'Equinox', 'Traverse'],
        baseYears: { start: 1911, end: 2024 }
    },
    'Chrysler': {
        models: ['300', 'Pacifica', 'Aspen', 'Town & Country', 'Voyager'],
        baseYears: { start: 1925, end: 2024 }
    },
    'Dodge': {
        models: ['Dart', 'Charger', 'Challenger', 'Durango', 'Grand Caravan'],
        baseYears: { start: 1901, end: 2024 }
    },
    'Ram': {
        models: ['1500', '2500', '3500', 'ProMaster', 'Promaster City'],
        baseYears: { start: 1981, end: 2024 }
    },
    'Tesla': {
        models: ['Model 3', 'Model S', 'Model X', 'Model Y', 'Cybertruck'],
        baseYears: { start: 2008, end: 2024 }
    },
    'Porsche': {
        models: ['911', 'Cayenne', 'Macan', 'Panamera', 'Taycan'],
        baseYears: { start: 1948, end: 2024 }
    }
};

// Generar datos para cada marca
Object.entries(brands).forEach(([brand, info]) => {
    const output = {};
    output[brand] = {};

    info.models.forEach(model => {
        const generations = [];

        // Generar 1-2 generaciones por modelo
        const genCount = Math.floor(Math.random() * 2) + 1;
        for (let i = 0; i < genCount; i++) {
            const startYear = info.baseYears.start + (i * 8);
            const endYear = startYear + 7;

            const gen = {
                name: 'Mk' + (i + 1),
                years: { start: startYear, end: endYear },
                type_codes: ['A' + (i + 1)],
                platforms: ['Platform A' + (i + 1)],
                engines: [
                    {
                        displacement: '1.6',
                        fuel_type: 'Petrol',
                        power_range: [100, 130],
                        torque: [175, 200, 220],
                        transmission: ['manual', 'automatic'],
                        drive_type: ['fwd'],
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
                        displacement: '2.0',
                        fuel_type: 'Diesel',
                        power_range: [120, 150],
                        torque: [250, 280, 310],
                        transmission: ['manual', 'automatic'],
                        drive_type: ['fwd', 'awd'],
                        emissions: [130, 140, 150],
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
            };

            generations.push(gen);
        }

        output[brand][model] = {
            name: model,
            description: brand + ' ' + model + ' is a vehicle model from ' + brand,
            generations: generations
        };
    });

    const fileName = brand.replace(/ /g, '_').toLowerCase() + '.js';
    const filePath = 'database/json/' + fileName;
    fs.writeFileSync(filePath, 'export default ' + JSON.stringify(output, null, 2) + ';');
    console.log('Updated ' + filePath);
});

console.log('\nDone!');
