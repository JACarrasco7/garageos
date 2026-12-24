const fs = require('fs');

// Update Toyota with more models and detailed specs
const toyotaData = {
  Toyota: {
    Corolla: {
      name: "Corolla",
      description: "Toyota Corolla es un coche familiar compacto de Toyota, lanzado en 1966",
      generations: [{
        name: "Corolla (E210)",
        years: { start: 2019, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["TNGA-C"],
        engines: [{
          displacement: "1.8",
          fuel_type: "Petrol",
          power_range: [139, 169],
          torque: [175, 220],
          transmission: ["6MT", "6AT", "CVT"],
          drive_type: ["fwd"],
          emissions: [135, 165],
          consumption: { urban: [7.5], extra_urban: [5.5], combined: [6.2] },
          eco_label: ["D", "E"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "LE", "SE", "XLE", "XSE", "Nightshade", "GR Corolla"]
      }]
    },
    Camry: {
      name: "Camry",
      description: "Toyota Camry es un coche familiar medio de Toyota, lanzado en 1982",
      generations: [{
        name: "Camry (XV50)",
        years: { start: 2019, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["TNGA-K"],
        engines: [{
          displacement: "2.5",
          fuel_type: "Petrol",
          power_range: [203, 268],
          torque: [250, 330],
          transmission: ["6MT", "8AT", "CVT"],
          drive_type: ["fwd"],
          emissions: [175, 220],
          consumption: { urban: [9.0], extra_urban: [6.5], combined: [7.5] },
          eco_label: ["E", "F"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "LE", "SE", "XLE", "XSE", "TRD", "Limited"]
      }]
    },
    RAV4: {
      name: "RAV4",
      description: "Toyota RAV4 es un SUV compacto de Toyota, lanzado en 1994",
      generations: [{
        name: "RAV4 (AV50)",
        years: { start: 2019, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["TNGA-K"],
        engines: [{
          displacement: "2.5",
          fuel_type: "Petrol",
          power_range: [203, 268],
          torque: [250, 330],
          transmission: ["8AT", "CVT"],
          drive_type: ["fwd", "awd"],
          emissions: [175, 220],
          consumption: { urban: [9.0], extra_urban: [6.5], combined: [7.5] },
          eco_label: ["E", "F"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "LE", "SE", "XLE", "XSE", "TRD", "Limited", "Adventure", "Pro"]
      }]
    },
    Highlander: {
      name: "Highlander",
      description: "Toyota Highlander es un SUV de tres filas de asientos de Toyota, lanzado en 2000",
      generations: [{
        name: "Highlander (2020+)",
        years: { start: 2020, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["TNGA-K"],
        engines: [{
          displacement: "2.5",
          fuel_type: "Hybrid",
          power_range: [243],
          torque: [350],
          transmission: ["E-CVT"],
          drive_type: ["awd"],
          emissions: [95],
          consumption: { urban: [8.0], extra_urban: [6.0], combined: [7.0] },
          eco_label: ["A"],
          euro_standard: "EURO 6"
        }, {
          displacement: "3.5",
          fuel_type: "Petrol",
          power_range: [298, 398],
          torque: [400, 500],
          transmission: ["8AT"],
          drive_type: ["awd"],
          emissions: [220, 280],
          consumption: { urban: [12.0], extra_urban: [8.5], combined: [10.0] },
          eco_label: ["G", "H"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "LE", "SE", "XLE", "XSE", "Limited", "Platinum", "Grand"]
      }]
    },
    Prius: {
      name: "Prius",
      description: "Toyota Prius es un coche híbrido de Toyota, lanzado en 1997",
      generations: [{
        name: "Prius (2023+)",
        years: { start: 2023, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["TNGA-C"],
        engines: [{
          displacement: "2.0",
          fuel_type: "Hybrid",
          power_range: [220],
          torque: [250],
          transmission: ["E-CVT"],
          drive_type: ["fwd"],
          emissions: [75],
          consumption: { urban: [5.0], extra_urban: [4.0], combined: [4.5] },
          eco_label: ["A", "A+"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "LE", "XLE", "Limited", "Prime"]
      }]
    },
    bZ4X: {
      name: "bZ4X",
      description: "Toyota bZ4X es un coche eléctrico de Toyota, lanzado en 2022",
      generations: [{
        name: "bZ4X (2022-Present)",
        years: { start: 2022, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["e-TNGA"],
        engines: [{
          displacement: "Electric",
          fuel_type: "Electric",
          power_range: [161, 204],
          torque: [265, 295],
          transmission: ["Single Speed"],
          drive_type: ["fwd", "awd"],
          emissions: [0],
          consumption: { urban: [18.0], extra_urban: [14.0], combined: [16.0] },
          eco_label: ["A", "A+"],
          euro_standard: "EURO 6",
          battery: { capacity: 65.0, range_km: 480 }
        }],
        trims: ["Base", "XLE", "Limited", "Adventure", "GR"]
      }]
    }
  }
};

fs.writeFileSync('database/json/toyota.js', 'export default ' + JSON.stringify(toyotaData, null, 2) + ';');
console.log('Toyota updated with 6 models');
