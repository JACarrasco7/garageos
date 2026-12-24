const fs = require('fs');

// Update Fiat with more models and detailed specs
const fiatData = {
  Fiat: {
    "500": {
      name: "500",
      description: "Fiat 500 es un coche compacto de Fiat, lanzado en 1957",
      generations: [
        {
          name: "500 (2007)",
          years: { start: 2007, end: 2020 },
          type_codes: ["A1", "A2"],
          platforms: ["Platform 123"],
          engines: [
            {
              displacement: "1.2",
              fuel_type: "Petrol",
              power_range: [69, 107],
              torque: [175, 220],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [120, 140],
              consumption: { urban: [5.5], extra_urban: [4.2], combined: [4.8] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Pop", "Active", "Sport", "Lounge", "Legal", "1957 Edition", "Abarth 124"]
        }
      ]
    },
    Panda: {
      name: "Panda",
      description: "Fiat Panda es un coche compacto de Fiat, lanzado en 1980",
      generations: [
        {
          name: "Panda (4)",
          years: { start: 2012, end: 2020 },
          type_codes: ["A1", "A2"],
          platforms: ["Platform 123"],
          engines: [
            {
              displacement: "1.2",
              fuel_type: "Petrol",
              power_range: [69, 107],
              torque: [175, 220],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [120, 140],
              consumption: { urban: [5.5], extra_urban: [4.2], combined: [4.8] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Active", "Pop", "4x4", "Easy", "Natural Power"]
        }
      ]
    },
    Tipo: {
      name: "Tipo",
      description: "Fiat Tipo es un coche familiar compacto de Fiat, lanzado en 2012",
      generations: [
        {
          name: "Tipo (2020-Present)",
          years: { start: 2020, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["Compact Modular Platform"],
          engines: [
            {
              displacement: "1.3",
              fuel_type: "Petrol",
              power_range: [95, 130],
              torque: [150, 200],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [115, 145],
              consumption: { urban: [6.0], extra_urban: [4.5], combined: [5.2] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Active", "Pop", "4x4", "Easy", "Natural Power"]
        }
      ]
    },
    "500X": {
      name: "500X",
      description: "Fiat 500X es un SUV compacto de Fiat, lanzado en 2016",
      generations: [
        {
          name: "500X (2020-Present)",
          years: { start: 2020, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["Compact Modular Platform"],
          engines: [
            {
              displacement: "1.3",
              fuel_type: "Turbo Petrol",
              power_range: [130, 160],
              torque: [200, 250],
              transmission: ["6MT", "6AT"],
              drive_type: ["fwd", "awd"],
              emissions: [135, 165],
              consumption: { urban: [7.5], extra_urban: [5.5], combined: [6.5] },
              eco_label: ["C", "D"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Pop", "Active", "Sport", "Lounge", "Legal", "Abarth 124"]
        }
      ]
    },
    Doblò: {
      name: "Doblò",
      description: "Fiat Doblò es una furgoneta comercial de Fiat, lanzada en 1996",
      generations: [
        {
          name: "Doblò (2018-Present)",
          years: { start: 2018, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["Compact Modular Platform"],
          engines: [
            {
              displacement: "1.3",
              fuel_type: "Petrol",
              power_range: [95, 130],
              torque: [150, 200],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [115, 145],
              consumption: { urban: [6.0], extra_urban: [4.5], combined: [5.2] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Active", "Pop", "4x4", "Easy", "Natural Power"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/fiat.js', 'export default ' + JSON.stringify(fiatData, null, 2) + ';');
console.log('Fiat updated with 5 models');
