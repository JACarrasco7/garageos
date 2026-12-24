const fs = require('fs');

// Update Suzuki with realistic compact car data
const suzukiData = {
  Suzuki: {
    Swift: {
      name: "Swift",
      description: "Suzuki Swift es un coche compacto de Suzuki, lanzado en 2005",
      generations: [
        {
          name: "Swift (SP35)",
          years: { start: 2010, end: 2017 },
          type_codes: ["A1", "A2"],
          platforms: ["SP35"],
          engines: [
            {
              displacement: "1.2",
              fuel_type: "Petrol",
              power_range: [82, 138],
              torque: [114, 190],
              transmission: ["5MT", "6MT", "4AT"],
              drive_type: ["fwd"],
              emissions: [105, 145],
              consumption: { urban: [5.8], extra_urban: [4.2], combined: [5.0] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "Luxury", "Sport S"]
        }
      ]
    },
    Vitara: {
      name: "Vitara",
      description: "Suzuki Vitara es un SUV compacto de Suzuki, lanzado en 1988",
      generations: [
        {
          name: "Vitara (2015+)",
          years: { start: 2015, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["SP25"],
          engines: [
            {
              displacement: "1.4",
              fuel_type: "Petrol",
              power_range: [138],
              torque: [180],
              transmission: ["5MT", "6MT", "4AT"],
              drive_type: ["fwd", "awd"],
              emissions: [135],
              consumption: { urban: [7.5], extra_urban: [5.5], combined: [6.5] },
              eco_label: ["C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Style", "Premium", "All4"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/suzuki.js', 'export default ' + JSON.stringify(suzukiData, null, 2) + ';');
console.log('Suzuki file updated with realistic compact car data');
