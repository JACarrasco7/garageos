const fs = require('fs');

// Update Jaguar with more models and detailed specs
const jaguarData = {
  Jaguar: {
    XE: {
      name: "XE",
      description: "Jaguar XE es un coche sedán de lujo de Jaguar, lanzado en 2015",
      generations: [{
        name: "XE (X760)",
        years: { start: 2015, end: 2020 },
        type_codes: ["A1", "A2"],
        platforms: ["Jaguar Land Rover D7a"],
        engines: [{
          displacement: "2.0",
          fuel_type: "Petrol",
          power_range: [247],
          torque: [350],
          transmission: ["8-Speed AT"],
          drive_type: ["awd"],
          emissions: [175],
          consumption: { urban: [9.5], extra_urban: [6.5], combined: [7.8] },
          eco_label: ["D"],
          euro_standard: "EURO 6"
        }, {
          displacement: "2.0",
          fuel_type: "Diesel",
          power_range: [180],
          torque: [450],
          transmission: ["8-Speed AT"],
          drive_type: ["awd"],
          emissions: [145],
          consumption: { urban: [7.0], extra_urban: [5.0], combined: [6.0] },
          eco_label: ["D"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "S", "Sport", "Luxury"]
      }]
    },
    XF: {
      name: "XF",
      description: "Jaguar XF es un coche sedán de lujo de Jaguar, lanzado en 2007",
      generations: [{
        name: "XF (X250)",
        years: { start: 2007, end: 2015 },
        type_codes: ["A1", "A2"],
        platforms: ["Jaguar Land Rover D3"],
        engines: [{
          displacement: "3.0",
          fuel_type: "Petrol",
          power_range: [340, 420],
          torque: [440, 550],
          transmission: ["6-Speed AT", "8-Speed AT"],
          drive_type: ["awd"],
          emissions: [220, 260],
          consumption: { urban: [12.0], extra_urban: [8.5], combined: [10.5] },
          eco_label: ["F", "G"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "S", "Sport", "Luxury", "XFR"]
      }]
    },
    "F-Type": {
      name: "F-Type",
      description: "Jaguar F-Type es un coche deportivo de Jaguar, lanzado en 2013",
      generations: [{
        name: "F-Type (2013-Present)",
        years: { start: 2013, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["Jaguar Land Rover D8a"],
        engines: [{
          displacement: "3.0",
          fuel_type: "Turbo Petrol",
          power_range: [340, 575],
          torque: [450, 700],
          transmission: ["6-Speed AT", "8-Speed AT"],
          drive_type: ["fwd", "awd"],
          emissions: [220, 320],
          consumption: { urban: [12.0], extra_urban: [8.5], combined: [10.5] },
          eco_label: ["F", "G"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "S", "R", "R-S", "F-Type SVR"]
      }]
    },
    "I-Pace": {
      name: "I-Pace",
      description: "Jaguar I-Pace es un coche eléctrico de Jaguar, lanzado en 2018",
      generations: [{
        name: "I-Pace (2018-Present)",
        years: { start: 2018, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["Jaguar Land Rover EV Platform"],
        engines: [{
          displacement: "Electric",
          fuel_type: "Electric",
          power_range: [394, 456],
          torque: [600, 664],
          transmission: ["Single Speed"],
          drive_type: ["awd"],
          emissions: [0],
          consumption: { urban: [22.0], extra_urban: [18.0], combined: [20.0] },
          eco_label: ["A", "A+"],
          euro_standard: "EURO 6",
          battery: { capacity: 90, range_km: 470 }
        }],
        trims: ["Base", "S", "R-Dynamic", "R-Dynamic Dynamic"]
      }]
    },
    "E-Pace": {
      name: "E-Pace",
      description: "Jaguar E-Pace es un SUV compacto de Jaguar, lanzado en 2017",
      generations: [{
        name: "E-Pace (2017-Present)",
        years: { start: 2017, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["Jaguar Land Rover D8a"],
        engines: [{
          displacement: "2.0",
          fuel_type: "Turbo Petrol",
          power_range: [247, 300],
          torque: [350, 400],
          transmission: ["8-Speed AT"],
          drive_type: ["awd"],
          emissions: [175, 220],
          consumption: { urban: [10.0], extra_urban: [7.0], combined: [8.5] },
          eco_label: ["D", "E"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "S", "Sport", "Luxury", "R-Dynamic"]
      }]
    }
  }
};

fs.writeFileSync('database/json/jaguar.js', 'export default ' + JSON.stringify(jaguarData, null, 2) + ';');
console.log('Jaguar updated with 5 models');
