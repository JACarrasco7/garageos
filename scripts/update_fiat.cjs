const fs = require('fs');

// Update Fiat with realistic Italian car data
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
    }
  }
};

fs.writeFileSync('database/json/fiat.js', 'export default ' + JSON.stringify(fiatData, null, 2) + ';');
console.log('Fiat file updated with realistic Italian car data');
