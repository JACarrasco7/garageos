const fs = require('fs');

// Update Nissan with realistic Japanese car data
const nissanData = {
  Nissan: {
    Qashqai: {
      name: "Qashqai",
      description: "Nissan Qashqai es un SUV compacto de Nissan, lanzado en 2007",
      generations: [
        {
          name: "Qashqai (J10)",
          years: { start: 2017, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["CMF-C"],
          engines: [
            {
              displacement: "1.3",
              fuel_type: "Turbo Petrol",
              power_range: [115, 160],
              torque: [180, 260],
              transmission: ["6MT", "6AT"],
              drive_type: ["fwd", "awd"],
              emissions: [125, 165],
              consumption: { urban: [6.5], extra_urban: [4.8], combined: [5.5] },
              eco_label: ["C", "D"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "S", "SV", "SL", "N-Tech", "Premium"]
        }
      ]
    },
    "X-Trail": {
      name: "X-Trail",
      description: "Nissan X-Trail es un SUV familiar de Nissan, lanzado en 2001",
      generations: [
        {
          name: "X-Trail (R32)",
          years: { start: 2020, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["CMF-C"],
          engines: [
            {
              displacement: "1.5",
              fuel_type: "Turbo Petrol",
              power_range: [185, 200],
              torque: [300, 350],
              transmission: ["X-CVT"],
              drive_type: ["fwd", "awd"],
              emissions: [155, 175],
              consumption: { urban: [8.5], extra_urban: [6.0], combined: [7.0] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "S", "G", "GT", "N-Tech", "Premium"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/nissan.js', 'export default ' + JSON.stringify(nissanData, null, 2) + ';');
console.log('Nissan file updated with realistic Japanese car data');
