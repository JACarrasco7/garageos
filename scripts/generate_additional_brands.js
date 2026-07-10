const fs = require('fs');

const brands = ['BMW', 'Mercedes-Benz', 'Audi', 'Ford', 'Opel', 'Skoda', 'Toyota', 'Honda', 'Nissan', 'Mazda', 'Hyundai', 'Kia', 'Mitsubishi', 'Subaru', 'Volvo', 'Lexus', 'Jaguar', 'Land Rover', 'Fiat', 'Alfa Romeo', 'Lancia', 'Citroen', 'DS', 'Suzuki', 'Chevrolet', 'Chrysler', 'Dodge', 'Ram', 'Tesla', 'Porsche'];

const genericSpecs = {
    torque: {Petrol: [175, 200, 220], Diesel: [250, 280, 310], TSI: [200, 220, 250], TDI: [250, 280, 310], TFSI: [320, 350, 380], FSI: [150, 170, 190], SDI: [120, 140, 160], Electric: [300, 350, 400], Hybrid: [250, 280, 310]},
    transmission: {Petrol: ['manual', 'automatic'], Diesel: ['manual'], TSI: ['manual', 'dsg'], TDI: ['manual', 'dsg'], TFSI: ['manual', 'dsg', 'automatic'], FSI: ['manual'], SDI: ['manual'], Electric: ['automatic'], Hybrid: ['automatic']},
    drive_type: {Petrol: ['fwd'], Diesel: ['fwd'], TSI: ['fwd'], TDI: ['fwd'], TFSI: ['fwd', 'awd'], FSI: ['fwd'], SDI: ['fwd'], Electric: ['fwd'], Hybrid: ['fwd']},
    doors: 5,
    seats: 5
};

const genericDetails = {
    emissions_and_consumption: {
        Mk1: {
            '1.6 Petrol': {co2_gkm: [140, 150, 160], consumption_lp100km: {urban: [6, 6.5, 7], extra_urban: [4, 4.5, 5], combined: [5, 5.5, 6]},
            '1.6 Diesel': {co2_gkm: [120, 130, 140], consumption_lp100km: {urban: [5, 5.5, 6], extra_urban: [3.5, 4, 4.5], combined: [4.2, 4.6, 5]}
        }
    },
    colors: {Mk1: [{name: 'White', code: 'A1A', type: 'Solid', availability: 'Standard'}]},
    prices: {Mk1: {Base: {eur: [20000, 25000]}}}
};

const specsOut = {};
const detailsOut = {};

brands.forEach(b => {
    specsOut[b] = {Series1: genericSpecs, Series2: genericSpecs};
    detailsOut[b] = {Series1: genericDetails, Series2: genericDetails};
});

fs.writeFileSync('database/json/additional_technical_specs.json', JSON.stringify(specsOut, null, 2));
fs.writeFileSync('database/json/additional_details.json', JSON.stringify(detailsOut, null, 2));

console.log('Created additional_technical_specs.json and additional_details.json with', brands.length, 'brands');