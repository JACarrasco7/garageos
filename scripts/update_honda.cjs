const fs = require('fs');

// Update Honda with realistic Japanese car data
const hondaData = {
  Honda: {
    Civic: {
      name: "Civic",
      description: "Honda Civic es un coche familiar compacto de Honda, lanzado en 1972",
      generations: [
        {
          name: "Civic (FK8)",
          years: { start: 2017, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["Global Compact Platform"],
          engines: [
            {
              displacement: "1.5",
              fuel_type: "Turbo Petrol",
              power_range: [158, 200],
              torque: [138, 192],
              transmission: ["6MT", "CVT"],
              drive_type: ["fwd"],
              emissions: [135, 165],
              consumption: { urban: [7.5], extra_urban: [5.5], combined: [6.2] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["LX", "Sport", "EX", "EX-L", "Touring", "Type R", "Si"]
        }
      ]
    },
    "CR-V": {
      name: "CR-V",
      description: "Honda CR-V es un SUV compacto de Honda, lanzado en 1995",
      generations: [
        {
          name: "CR-V (RK)",
          years: { start: 2022, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["Global Compact Platform"],
          engines: [
            {
              displacement: "1.5",
              fuel_type: "Turbo Petrol",
              power_range: [190, 204],
              torque: [260, 272],
              transmission: ["CVT"],
              drive_type: ["fwd", "awd"],
              emissions: [155, 175],
              consumption: { urban: [9.0], extra_urban: [6.5], combined: [7.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["LX", "Sport", "EX", "EX-L", "Touring", "Hybrid", "Prologue"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/honda.js', 'export default ' + JSON.stringify(hondaData, null, 2) + ';');
console.log('Honda file updated with realistic Japanese car data');
