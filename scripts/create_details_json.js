import fs from 'fs';

const brands = ['BMW', 'Mercedes-Benz', 'Audi', 'Ford', 'Opel', 'Skoda', 'Toyota', 'Honda', 'Nissan', 'Mazda', 'Hyundai', 'Kia', 'Mitsubishi', 'Subaru', 'Volvo', 'Lexus', 'Jaguar', 'Land Rover', 'Fiat', 'Alfa Romeo', 'Lancia', 'Citroen', 'DS', 'Suzuki', 'Chevrolet', 'Chrysler', 'Dodge', 'Ram', 'Tesla', 'Porsche'];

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

const detailsOut = {};

brands.forEach(brand => {
    const models = brandModels[brand] || ['Model'];
    detailsOut[brand] = {};

    models.forEach(model => {
        detailsOut[brand][model] = {
            emissions_and_consumption: {
                Mk1: {
                    '1.6 Petrol': {
                        co2_gkm: [140, 150, 160],
                        consumption_lp100km: {
                            urban: [6, 6.5, 7],
                            extra_urban: [4, 4.5, 5],
                            combined: [5, 5.5, 6]
                        }
                    },
                    '1.6 Diesel': {
                        co2_gkm: [120, 130, 140],
                        consumption_lp100km: {
                            urban: [5, 5.5, 6],
                            extra_urban: [3.5, 4, 4.5],
                            combined: [4.2, 4.6, 5]
                        }
                    }
                }
            },
            colors: {
                Mk1: [
                    {name: 'White', code: 'A1A', type: 'Solid', availability: 'Standard'},
                    {name: 'Black', code: 'A2B', type: 'Solid', availability: 'Standard'},
                    {name: 'Silver', code: 'A3S', type: 'Metallic', availability: 'Optional'}
                ]
            },
            prices: {
                Mk1: {
                    Base: {eur: [20000, 25000]},
                    Sport: {eur: [25000, 30000]},
                    Luxury: {eur: [30000, 35000]}
                }
            }
        };
    });
});

fs.writeFileSync('database/json/additional_details.json', JSON.stringify(detailsOut, null, 2));
console.log('Created additional_details.json with', brands.length, 'brands');
