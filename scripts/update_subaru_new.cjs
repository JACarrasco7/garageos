const fs = require('fs');

// Update Subaru with more models and detailed specs
const subaruData = {
  Subaru: {
    Impreza: {
      name: "Impreza",
      description: "Subaru Impreza es un coche familiar compacto de Subaru, lanzado en 1992",
      generations: [{
        name: "Impreza (GC8)",
        years: { start: 2015, end: 2021 },
        type_codes: ["A1", "A2"],
        platforms: ["Subaru Global Platform"],
        engines: [{
          displacement: "2.0",
          fuel_type: "Petrol",
          power_range: [152, 268],
          torque: [250, 350],
          transmission: ["6MT", "6AT"],
          drive_type: ["awd"],
          emissions: [165, 220],
          consumption: { urban: [9.5], extra_urban: [7.0], combined: [8.0] },
          eco_label: ["D", "E"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "Sport", "Premium", "Limited", "WRX", "WRX STI"]
      }]
    },
    Outback: {
      name: "Outback",
      description: "Subaru Outback es un SUV familiar de Subaru, lanzado en 1994",
      generations: [{
        name: "Outback (BP)",
        years: { start: 2019, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["Subaru Global Platform"],
        engines: [{
          displacement: "2.0",
          fuel_type: "Turbo Petrol",
          power_range: [260, 290],
          torque: [350, 400],
          transmission: ["6AT"],
          drive_type: ["awd"],
          emissions: [195, 220],
          consumption: { urban: [10.5], extra_urban: [7.5], combined: [8.5] },
          eco_label: ["E", "F"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "Premium", "Limited", "Touring", "Onyx Edition"]
      }]
    },
    Forester: {
      name: "Forester",
      description: "Subaru Forester es un SUV compacto de Subaru, lanzado en 1997",
      generations: [{
        name: "Forester (2022+)",
        years: { start: 2022, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["Subaru Global Platform"],
        engines: [{
          displacement: "2.0",
          fuel_type: "Turbo Petrol",
          power_range: [260, 290],
          torque: [350, 400],
          transmission: ["6AT"],
          drive_type: ["awd"],
          emissions: [195, 220],
          consumption: { urban: [10.5], extra_urban: [7.5], combined: [8.5] },
          eco_label: ["E", "F"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "Premium", "Limited", "Touring", "Onyx Edition"]
      }]
    },
    Crosstrek: {
      name: "Crosstrek",
      description: "Subaru Crosstrek es un SUV subcompacto de Subaru, lanzado en 2017",
      generations: [{
        name: "Crosstrek (2022+)",
        years: { start: 2022, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["Subaru Global Platform"],
        engines: [{
          displacement: "2.0",
          fuel_type: "Turbo Petrol",
          power_range: [174, 260],
          torque: [250, 350],
          transmission: ["6AT"],
          drive_type: ["awd"],
          emissions: [175, 220],
          consumption: { urban: [10.0], extra_urban: [7.0], combined: [8.0] },
          eco_label: ["D", "E"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "Premium", "Limited", "Touring", "Onyx Edition"]
      }]
    },
    Levorg: {
      name: "Levorg",
      description: "Subaru Levorg es un coche familiar de Subaru, lanzado en 2012",
      generations: [{
        name: "Levorg (2020+)",
        years: { start: 2020, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["Subaru Global Platform"],
        engines: [{
          displacement: "2.0",
          fuel_type: "Turbo Petrol",
          power_range: [260, 290],
          torque: [350, 400],
          transmission: ["6AT"],
          drive_type: ["awd"],
          emissions: [195, 220],
          consumption: { urban: [10.5], extra_urban: [7.5], combined: [8.5] },
          eco_label: ["E", "F"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "Premium", "Limited", "Touring", "Onyx Edition"]
      }]
    }
  }
};

fs.writeFileSync('database/json/subaru.js', 'export default ' + JSON.stringify(subaruData, null, 2) + ';');
console.log('Subaru updated with 5 models');
