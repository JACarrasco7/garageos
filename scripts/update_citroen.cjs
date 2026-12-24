const fs = require('fs');

// Update Citroen with realistic French car data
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
    }
  }
};

fs.writeFileSync('database/json/citroen.js', 'export default ' + JSON.stringify(citroenData, null, 2) + ';');
console.log('Citroen file updated with realistic French car data');
