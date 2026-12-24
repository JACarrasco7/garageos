const fs = require('fs');

// Update Kia with realistic Korean car data
const kiaData = {
  Kia: {
    Ceed: {
      name: "Ceed",
      description: "Kia Ceed es un coche familiar compacto de Kia, lanzado en 1997",
      generations: [
        {
          name: "Ceed (GK)",
          years: { start: 2018, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["K2"],
          engines: [
            {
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
            }
          ],
          trims: ["Base", "Sport", "GT-Line", "Premium", "GT"]
        }
      ]
    },
    Sportage: {
      name: "Sportage",
      description: "Kia Sportage es un SUV compacto de Kia, lanzado en 1993",
      generations: [
        {
          name: "Sportage (LX)",
          years: { start: 2017, end: 2022 },
          type_codes: ["A1", "A2"],
          platforms: ["K2"],
          engines: [
            {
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
            }
          ],
          trims: ["Base", "S", "EX", "GT-Line", "SX"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/kia.js', 'export default ' + JSON.stringify(kiaData, null, 2) + ';');
console.log('Kia file updated with realistic Korean car data');
