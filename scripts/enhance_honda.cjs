const fs = require('fs');

// Update Honda with more models and detailed specs
const hondaData = {
  Honda: {
    Civic: {
      name: "Civic",
      description: "Honda Civic es un coche familiar compacto de Honda, lanzado en 1972",
      generations: [
        {
          name: "FK8 (2017-Present)",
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
              euro_standard: "EURO 6",
              power_details: {
                "1.5 Turbo": [158],
                "1.5 Turbo VTEC": [180],
                "1.5 Turbo Type R": [200]
              }
            }
          ],
          trims: ["LX", "Sport", "EX", "EX-L", "Touring", "Type R", "Si", "Sport Touring", "Sport EX", "Sport EX-L"]
        },
        {
          name: "FK (2012-2017)",
          years: { start: 2012, end: 2017 },
          type_codes: ["A1", "A2"],
          platforms: ["Global Compact Platform"],
          engines: [
            {
              displacement: "1.8",
              fuel_type: "Petrol",
              power_range: [140, 158],
              torque: [170, 180],
              transmission: ["6MT", "CVT"],
              drive_type: ["fwd"],
              emissions: [145, 165],
              consumption: { urban: [8.0], extra_urban: [5.8], combined: [6.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["DX", "LX", "EX", "EX-L", "Touring", "Si", "Type R"]
        }
      ]
    },
    "CR-V": {
      name: "CR-V",
      description: "Honda CR-V es un SUV compacto de Honda, lanzado en 1995",
      generations: [
        {
          name: "RK (2022-Present)",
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
              euro_standard: "EURO 6",
              power_details: {
                "1.5 Turbo": [190],
                "1.5 Turbo AWD": [204]
              }
            }
          ],
          trims: ["LX", "Sport", "EX", "EX-L", "Touring", "Hybrid", "Prologue"]
        },
        {
          name: "GK (2017-2022)",
          years: { start: 2017, end: 2022 },
          type_codes: ["A1", "A2"],
          platforms: ["Global Compact Platform"],
          engines: [
            {
              displacement: "1.5",
              fuel_type: "Petrol",
              power_range: [158, 190],
              torque: [220, 260],
              transmission: ["CVT"],
              drive_type: ["fwd", "awd"],
              emissions: [145, 175],
              consumption: { urban: [9.5], extra_urban: [7.0], combined: [8.0] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["LX", "Sport", "EX", "EX-L", "Touring", "Hybrid"]
        }
      ]
    },
    "HR-V": {
      name: "HR-V",
      description: "Honda HR-V es un SUV subcompacto de Honda, lanzado en 2015",
      generations: [
        {
          name: "XZ (2015-Present)",
          years: { start: 2015, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["Global Compact Platform"],
          engines: [
            {
              displacement: "1.5",
              fuel_type: "Petrol",
              power_range: [130, 158],
              torque: [220, 260],
              transmission: ["CVT"],
              drive_type: ["fwd"],
              emissions: [135, 165],
              consumption: { urban: [9.0], extra_urban: [6.5], combined: [7.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["LX", "EX", "EX-L", "Touring", "Hybrid"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/honda.js', 'export default ' + JSON.stringify(hondaData, null, 2) + ';');
console.log('Honda file updated with enhanced Japanese car data');
