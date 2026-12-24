const fs = require('fs');

// Update Hyundai with realistic Korean car data
const hyundaiData = {
  Hyundai: {
    i30: {
      name: "i30",
      description: "Hyundai i30 es un coche familiar compacto de Hyundai, lanzado en 2007",
      generations: [
        {
          name: "i30 (PN)",
          years: { start: 2019, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["N3"],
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
          trims: ["Base", "Style", "Premium", "N Line", "Performance"]
        }
      ]
    },
    Tucson: {
      name: "Tucson",
      description: "Hyundai Tucson es un SUV compacto de Hyundai, lanzado en 2004",
      generations: [
        {
          name: "Tucson (LM)",
          years: { start: 2020, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["N3"],
          engines: [
            {
              displacement: "1.6",
              fuel_type: "Turbo Petrol",
              power_range: [177, 230],
              torque: [265, 353],
              transmission: ["6AT"],
              drive_type: ["fwd", "awd"],
              emissions: [155, 195],
              consumption: { urban: [8.5], extra_urban: [6.0], combined: [7.0] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Style", "Premium", "Limited", "Ultimate", "N Line"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/hyundai.js', 'export default ' + JSON.stringify(hyundaiData, null, 2) + ';');
console.log('Hyundai file updated with realistic Korean car data');
