const fs = require('fs');

// Update Lancia with more models and detailed specs
const lanciaData = {
  Lancia: {
    Ypsilon: {
      name: "Ypsilon",
      description: "Lancia Ypsilon es un coche compacto de Lancia, lanzado en 2005",
      generations: [{
        name: "Ypsilon (166)",
        years: { start: 2005, end: 2020 },
        type_codes: ["A1"],
        platforms: ["Platform 166"],
        engines: [{
          displacement: "1.4",
          fuel_type: "Petrol",
          power_range: [87, 120],
          torque: [130, 160],
          transmission: ["5MT", "6MT", "6AT"],
          drive_type: ["fwd"],
          emissions: [130, 150],
          consumption: { urban: [6.5], extra_urban: [4.8], combined: [5.5] },
          eco_label: ["C"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "S", "Sport", "Executive"]
      }]
    },
    Delta: {
      name: "Delta",
      description: "Lancia Delta es un coche compacto de Lancia, lanzado en 1984",
      generations: [{
        name: "Delta (188)",
        years: { start: 1984, end: 2003 },
        type_codes: ["A1", "A2"],
        platforms: ["Platform 188"],
        engines: [{
          displacement: "1.6",
          fuel_type: "Petrol",
          power_range: [120, 150],
          torque: [200, 250],
          transmission: ["5MT", "6MT", "5AT"],
          drive_type: ["fwd"],
          emissions: [145, 165],
          consumption: { urban: [7.0], extra_urban: [5.0], combined: [6.0] },
          eco_label: ["C", "D"],
          euro_standard: "EURO 5"
        }],
        trims: ["Base", "Evolution", "Integrale"]
      }]
    },
    The: {
      name: "The",
      description: "Lancia The es un coche familiar medio de Lancia, lanzado en 2011",
      generations: [{
        name: "The (2011-Present)",
        years: { start: 2011, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["Platform 166"],
        engines: [{
          displacement: "1.4",
          fuel_type: "Petrol",
          power_range: [95, 120],
          torque: [150, 180],
          transmission: ["5MT", "6MT", "6AT"],
          drive_type: ["fwd"],
          emissions: [120, 145],
          consumption: { urban: [6.5], extra_urban: [4.8], combined: [5.5] },
          eco_label: ["C", "D"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "S", "Sport", "Executive"]
      }]
    },
    Phedra: {
      name: "Phedra",
      description: "Lancia Phedra es una furgoneta comercial de Lancia, lanzada en 2020",
      generations: [{
        name: "Phedra (2020-Present)",
        years: { start: 2020, end: null },
        type_codes: ["A1", "A2"],
        platforms: ["Platform 166"],
        engines: [{
          displacement: "1.4",
          fuel_type: "Petrol",
          power_range: [95, 120],
          torque: [150, 180],
          transmission: ["5MT", "6MT", "6AT"],
          drive_type: ["fwd"],
          emissions: [120, 145],
          consumption: { urban: [6.5], extra_urban: [4.8], combined: [5.5] },
          eco_label: ["C", "D"],
          euro_standard: "EURO 6"
        }],
        trims: ["Base", "S", "Sport", "Executive"]
      }]
    }
  }
};

fs.writeFileSync('database/json/lancia.js', 'export default ' + JSON.stringify(lanciaData, null, 2) + ';');
console.log('Lancia updated with 4 models');
