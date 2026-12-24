const fs = require('fs');

// Update DS with realistic premium compact car data
const dsData = {
  DS: {
    DS3: {
      name: "DS3",
      description: "DS DS3 es un coche compacto premium de DS, lanzado en 2009",
      generations: [
        {
          name: "DS3 (2016-2023)",
          years: { start: 2016, end: 2023 },
          type_codes: ["A1", "A2"],
          platforms: ["PSA EMP2"],
          engines: [
            {
              displacement: "1.2",
              fuel_type: "Petrol",
              power_range: [110, 180],
              torque: [205, 230],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [110, 145],
              consumption: { urban: [5.8], extra_urban: [4.2], combined: [5.0] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Style", "Prestige", "Performance"]
        }
      ]
    },
    DS4: {
      name: "DS4",
      description: "DS DS4 es un coche compacto SUV premium de DS, lanzado en 2011",
      generations: [
        {
          name: "DS4 (2011-2019)",
          years: { start: 2011, end: 2019 },
          type_codes: ["A1", "A2"],
          platforms: ["PSA EMP2"],
          engines: [
            {
              displacement: "1.6",
              fuel_type: "Petrol",
              power_range: [120, 200],
              torque: [200, 300],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [130, 170],
              consumption: { urban: [6.5], extra_urban: [4.8], combined: [5.5] },
              eco_label: ["C", "D"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Style", "Prestige", "Performance"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/ds.js', 'export default ' + JSON.stringify(dsData, null, 2) + ';');
console.log('DS file updated with realistic premium compact car data');
