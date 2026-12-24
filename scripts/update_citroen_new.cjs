const fs = require('fs');

// Update Citroen with more models and detailed specs
const citroenData = {
  Citroen: {
    C3: {
      name: "C3",
      description: "Citroen C3 es un coche compacto de Citroen, lanzado en 2002",
      generations: [
        {
          name: "C3 (PF1)",
          years: { start: 2016, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["PSA CMP"],
          engines: [
            {
              displacement: "1.2",
              fuel_type: "PureTech",
              power_range: [75, 130],
              torque: [150, 205],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [105, 145],
              consumption: { urban: [5.8], extra_urban: [4.2], combined: [5.0] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Feel", "Airscape", "Top", "Premium"]
        }
      ]
    },
    C4: {
      name: "C4",
      description: "Citroen C4 es un coche compacto de Citroen, lanzado en 2005",
      generations: [
        {
          name: "C4 (PF2)",
          years: { start: 2020, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["PSA EMP2"],
          engines: [
            {
              displacement: "1.2",
              fuel_type: "PureTech",
              power_range: [100, 155],
              torque: [205, 250],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [115, 165],
              consumption: { urban: [6.0], extra_urban: [4.5], combined: [5.2] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sense", "Airdream", "Premium", "GT"]
        }
      ]
    },
    C5: {
      name: "C5",
      description: "Citroen C5 es un coche familiar medio de Citroen, lanzado en 1997",
      generations: [
        {
          name: "C5 (2022-Present)",
          years: { start: 2022, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["PSA EMP2"],
          engines: [
            {
              displacement: "1.6",
              fuel_type: "PureTech",
              power_range: [180, 225],
              torque: [250, 320],
              transmission: ["6AT", "8AT"],
              drive_type: ["fwd", "4x4"],
              emissions: [155, 195],
              consumption: { urban: [8.5], extra_urban: [5.5], combined: [6.8] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sense", "Airdream", "Premium", "GT"]
        }
      ]
    },
    "C4 Cactus": {
      name: "C4 Cactus",
      description: "Citroen C4 Cactus es un coche familiar compacto de Citroen, lanzado en 2014",
      generations: [
        {
          name: "C4 Cactus (2014-Present)",
          years: { start: 2014, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["PSA CMP"],
          engines: [
            {
              displacement: "1.2",
              fuel_type: "PureTech",
              power_range: [110, 155],
              torque: [205, 250],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [115, 165],
              consumption: { urban: [6.0], extra_urban: [4.5], combined: [5.2] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Feel", "Airscape", "Top", "Premium"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/citroen.js', 'export default ' + JSON.stringify(citroenData, null, 2) + ';');
console.log('Citroen updated with 4 models');
