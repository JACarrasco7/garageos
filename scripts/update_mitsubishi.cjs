const fs = require('fs');

// Update Mitsubishi with realistic Japanese car data
const mitsubishiData = {
  Mitsubishi: {
    Lancer: {
      name: "Lancer",
      description: "Mitsubishi Lancer es un coche familiar compacto de Mitsubishi, lanzado en 1972",
      generations: [
        {
          name: "Lancer (CA)",
          years: { start: 2015, end: 2022 },
          type_codes: ["A1", "A2"],
          platforms: ["CA"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "Petrol",
              power_range: [150, 168],
              torque: [200, 220],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd", "awd"],
              emissions: [165, 185],
              consumption: { urban: [9.0], extra_urban: [6.5], combined: [7.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "GLS", "GSR", "Sport", "RS"]
        }
      ]
    },
    Outlander: {
      name: "Outlander",
      description: "Mitsubishi Outlander es un SUV familiar de Mitsubishi, lanzado en 1998",
      generations: [
        {
          name: "Outlander (PHEV)",
          years: { start: 2022, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["PHEV"],
          engines: [
            {
              displacement: "2.4",
              fuel_type: "Hybrid",
              power_range: [222],
              torque: [350],
              transmission: ["6AT"],
              drive_type: ["awd"],
              emissions: [35],
              consumption: { urban: [2.5], extra_urban: [2.0], combined: [2.2] },
              eco_label: ["A"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "GLS", "Sport", "GT", "PHEV"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/mitsubishi.js', 'export default ' + JSON.stringify(mitsubishiData, null, 2) + ';');
console.log('Mitsubishi file updated with realistic Japanese car data');
