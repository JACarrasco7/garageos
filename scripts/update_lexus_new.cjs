const fs = require('fs');

// Update Lexus with more models and detailed specs
const lexusData = {
  Lexus: {
    IS: {
      name: "IS",
      description: "Lexus IS es una serie de coches sedán de lujo de Lexus, lanzada en 2005",
      generations: [{
        name: "IS (FSP)",
        years: { start: 2021, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["GA-F"],
        engines: [{
          displacement: "2.0",
          fuel_type: "Hybrid",
          power_range: [235],
          torque: [350],
          transmission: ["E-CVT"],
          drive_type: ["awd"],
          emissions: [75],
          consumption: { urban: [5.8], extra_urban: [4.2], combined: [4.9] },
          eco_label: ["A"],
          euro_standard: "EURO 6"
        }, {
          displacement: "3.5",
          fuel_type: "Petrol",
          power_range: [311, 467],
          torque: [400, 550],
          transmission: ["8-Speed AT"],
          drive_type: ["awd"],
          emissions: [220, 230],
          consumption: { urban: [11.0], extra_urban: [8.5], combined: [10.0] },
          eco_label: ["G", "H"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "Sport", "Luxury", "F Sport"]
      }]
    },
    ES: {
      name: "ES",
      description: "Lexus ES es una serie de coches sedán de lujo de Lexus, lanzada en 1990",
      generations: [{
        name: "ES (XX20)",
        years: { start: 2019, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["GA-K"],
        engines: [{
          displacement: "2.5",
          fuel_type: "Hybrid",
          power_range: [215],
          torque: [350],
          transmission: ["E-CVT"],
          drive_type: ["fwd"],
          emissions: [85],
          consumption: { urban: [6.0], extra_urban: [4.5], combined: [5.2] },
          eco_label: ["A"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "Luxury", "F Sport", "L"]
      }]
    },
    RX: {
      name: "RX",
      description: "Lexus RX es una serie de coches SUV de lujo de Lexus, lanzada en 2002",
      generations: [{
        name: "RX (GA-K)",
        years: { start: 2022, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["GA-K"],
        engines: [{
          displacement: "3.5",
          fuel_type: "Hybrid",
          power_range: [326],
          torque: [440],
          transmission: ["E-CVT"],
          drive_type: ["awd"],
          emissions: [95],
          consumption: { urban: [8.5], extra_urban: [6.5], combined: [7.5] },
          eco_label: ["A"],
          euro_standard: "EURO 6"
        }, {
          displacement: "3.5",
          fuel_type: "Petrol",
          power_range: [355, 405],
          torque: [500, 560],
          transmission: ["8-Speed AT"],
          drive_type: ["awd"],
          emissions: [200, 230],
          consumption: { urban: [11.0], extra_urban: [8.5], combined: [10.0] },
          eco_label: ["G", "H"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "Luxury", "F Sport", "L", "F Sport Handling"]
      }]
    },
    NX: {
      name: "NX",
      description: "Lexus NX es una serie de coches SUV subcompacto de Lexus, lanzada en 2014",
      generations: [{
        name: "NX (2022+)",
        years: { start: 2022, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["GA-K"],
        engines: [{
          displacement: "2.5",
          fuel_type: "Hybrid",
          power_range: [235],
          torque: [350],
          transmission: ["E-CVT"],
          drive_type: ["awd"],
          emissions: [95],
          consumption: { urban: [7.5], extra_urban: [5.5], combined: [6.5] },
          eco_label: ["A"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "Luxury", "F Sport", "L", "F Sport Handling"]
      }]
    },
    LC: {
      name: "LC",
      description: "Lexus LC es una serie de coches deportivos de lujo de Lexus, lanzada en 2017",
      generations: [{
        name: "LC (2017-Present)",
        years: { start: 2017, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["LF-G"],
        engines: [{
          displacement: "5.0",
          fuel_type: "Petrol",
          power_range: [467, 540],
          torque: [550, 650],
          transmission: ["10-Speed AT"],
          drive_type: ["rwd"],
          emissions: [280, 320],
          consumption: { urban: [13.0], extra_urban: [9.0], combined: [11.0] },
          eco_label: ["H", "I"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "Luxury", "F Sport", "L", "LC 500", "LC 500 Inspiration", "LC 500 L"]
      }]
    }
  }
};

fs.writeFileSync('database/json/lexus.js', 'export default ' + JSON.stringify(lexusData, null, 2) + ';');
console.log('Lexus updated with 5 models');
