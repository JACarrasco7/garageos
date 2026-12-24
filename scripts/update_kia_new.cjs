const fs = require('fs');

// Update Kia with more models and detailed specs
const kiaData = {
  Kia: {
    Ceed: {
      name: "Ceed",
      description: "Kia Ceed es un coche familiar compacto de Kia, lanzado en 1997",
      generations: [{
        name: "Ceed (GK)",
        years: { start: 2018, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["K2"],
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
        trims: ["Base", "Sport", "GT-Line", "Premium", "GT"]
      }]
    },
    Sportage: {
      name: "Sportage",
      description: "Kia Sportage es un SUV compacto de Kia, lanzado en 1993",
      generations: [{
        name: "Sportage (LX)",
        years: { start: 2017, end: 2022 },
        type_codes: ["A1", "A2"],
        platforms: ["K2"],
        engines: [{
          displacement: "2.0",
          fuel_type: "Petrol",
          power_range: [150, 180],
          torque: [200, 250],
          transmission: ["6AT"],
          drive_type: ["fwd", "awd"],
          emissions: [165, 195],
          consumption: { urban: [9.0], extra_urban: [6.5], combined: [7.5] },
          eco_label: ["D", "E"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "S", "EX", "GT-Line", "SX"]
      }]
    },
    Niro: {
      name: "Niro",
      description: "Kia Niro es un SUV híbrido de Kia, lanzado en 2016",
      generations: [{
        name: "Niro (2020-Present)",
        years: { start: 2020, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["K2"],
        engines: [{
          displacement: "1.6",
          fuel_type: "Hybrid",
          power_range: [139],
          torque: [260],
          transmission: ["6AT"],
          drive_type: ["fwd"],
          emissions: [75],
          consumption: { urban: [5.0], extra_urban: [4.0], combined: [4.5] },
          eco_label: ["A", "B"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "S", "EX", "GT-Line", "SX", "Limited"]
      }]
    },
    Seltos: {
      name: "Seltos",
      description: "Kia Seltos es un SUV subcompacto de Kia, lanzado en 2019",
      generations: [{
        name: "Seltos (2020-Present)",
        years: { start: 2020, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["K2"],
        engines: [{
          displacement: "1.4",
          fuel_type: "Petrol",
          power_range: [115, 160],
          torque: [170, 203],
          transmission: ["6AT"],
          drive_type: ["fwd", "awd"],
          emissions: [135, 165],
          consumption: { urban: [7.5], extra_urban: [5.5], combined: [6.5] },
          eco_label: ["C", "D"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "S", "EX", "GT-Line", "SX", "Limited"]
      }]
    },
    EV6: {
      name: "EV6",
      description: "Kia EV6 es un coche eléctrico de Kia, lanzado en 2021",
      generations: [{
        name: "EV6 (2021-Present)",
        years: { start: 2021, end: null },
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
          battery: { capacity: 77.4, range_km: 528 }
        }],
        trims: ["Base", "S", "EX", "GT-Line", "SX", "Limited"]
      }]
    }
  }
};

fs.writeFileSync('database/json/kia.js', 'export default ' + JSON.stringify(kiaData, null, 2) + ';');
console.log('Kia updated with 5 models');
