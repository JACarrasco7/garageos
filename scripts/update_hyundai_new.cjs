const fs = require('fs');

// Update Hyundai with more models
const hyundaiData = {
  Hyundai: {
    i30: {
      name: "i30",
      description: "Hyundai i30 es un coche familiar compacto de Hyundai, lanzado en 2007",
      generations: [{
        name: "i30 (PN)",
        years: { start: 2019, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["N3"],
        engines: [{
          displacement: "1.0",
          fuel_type: "Turbo Petrol",
          power_range: [100, 160],
          torque: [170, 203],
          transmission: ["6MT", "6AT"],
          drive_type: ["fwd"],
          emissions: [115, 145],
          consumption: { urban: [6.0], extra_urban: [4.5], combined: [5.2] },
          eco_label: ["B", "C"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "Style", "Premium", "N Line", "Performance"]
      }]
    },
    Tucson: {
      name: "Tucson",
      description: "Hyundai Tucson es un SUV compacto de Hyundai, lanzado en 2004",
      generations: [{
        name: "Tucson (2020-Present)",
        years: { start: 2020, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["N3"],
        engines: [{
          displacement: "1.6",
          fuel_type: "Turbo Petrol",
          power_range: [150, 177],
          torque: [260, 290],
          transmission: ["6AT", "7DCT"],
          drive_type: ["fwd", "awd"],
          emissions: [135, 165],
          consumption: { urban: [8.0], extra_urban: [5.5], combined: [6.5] },
          eco_label: ["C", "D"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "Style", "Premium", "N Line", "Limited", "Ultimate"]
      }]
    },
    Kona: {
      name: "Kona",
      description: "Hyundai Kona es un SUV subcompacto de Hyundai, lanzado en 2017",
      generations: [{
        name: "Kona (2020-Present)",
        years: { start: 2020, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["N3"],
        engines: [{
          displacement: "1.6",
          fuel_type: "Turbo Petrol",
          power_range: [177],
          torque: [290],
          transmission: ["7DCT"],
          drive_type: ["fwd", "awd"],
          emissions: [155],
          consumption: { urban: [9.0], extra_urban: [6.0], combined: [7.5] },
          eco_label: ["D", "E"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "Style", "Premium", "N Line", "Limited", "Ultimate"]
      }]
    },
    Ioniq: {
      name: "Ioniq",
      description: "Hyundai Ioniq es un coche híbrido/eléctrico de Hyundai, lanzado en 2016",
      generations: [{
        name: "Ioniq (2022-Present)",
        years: { start: 2022, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["E-GMP"],
        engines: [{
          displacement: "Electric",
          fuel_type: "Electric",
          power_range: [170, 320],
          torque: [250, 446],
          transmission: ["Single Speed"],
          drive_type: ["fwd", "awd"],
          emissions: [0],
          consumption: { urban: [18.0], extra_urban: [14.0], combined: [16.0] },
          eco_label: ["A", "A+"],
          euro_standard: "EURO 6",
          battery: { capacity: 77.4, range_km: 480 }
        }],
        trims: ["Base", "Style", "Premium", "N Line", "Limited", "Ultimate"]
      }]
    },
    "Santa Fe": {
      name: "Santa Fe",
      description: "Hyundai Santa Fe es un SUV de tres filas de asientos de Hyundai, lanzado en 2000",
      generations: [{
        name: "Santa Fe (2021-Present)",
        years: { start: 2021, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["N3"],
        engines: [{
          displacement: "2.5",
          fuel_type: "Petrol",
          power_range: [225, 281],
          torque: [300, 350],
          transmission: ["8AT"],
          drive_type: ["fwd", "awd"],
          emissions: [195, 240],
          consumption: { urban: [11.0], extra_urban: [8.0], combined: [9.5] },
          eco_label: ["E", "F"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "Style", "Premium", "N Line", "Limited", "Calligraphy"]
      }]
    }
  }
};

fs.writeFileSync('database/json/hyundai.js', 'export default ' + JSON.stringify(hyundaiData, null, 2) + ';');
console.log('Hyundai updated with 5 models');
