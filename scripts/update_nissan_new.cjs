const fs = require('fs');

// Update Nissan with more models and detailed specs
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
    },
    Ariya: {
      name: "Ariya",
      description: "Nissan Ariya es un coche eléctrico de Nissan, lanzado en 2021",
      generations: [
        {
          name: "Ariya (2021-Present)",
          years: { start: 2021, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["CMF-EV"],
          engines: [
            {
              displacement: "Electric",
              fuel_type: "Electric",
              power_range: [215, 428],
              torque: [380, 600],
              transmission: ["Single Speed"],
              drive_type: ["fwd", "awd"],
              emissions: [0],
              consumption: { urban: [18.0], extra_urban: [14.0], combined: [16.0] },
              eco_label: ["A", "A+"],
              euro_standard: "EURO 6",
              battery: { capacity: 87, range_km: 610 }
            }
          ],
          trims: ["Base", "S", "G", "GT", "Premium"]
        }
      ]
    },
    Leaf: {
      name: "Leaf",
      description: "Nissan Leaf es un coche eléctrico de Nissan, lanzado en 2010",
      generations: [
        {
          name: "Leaf (2022-Present)",
          years: { start: 2022, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["CMF-EV"],
          engines: [
            {
              displacement: "Electric",
              fuel_type: "Electric",
              power_range: [148, 215],
              torque: [320, 360],
              transmission: ["Single Speed"],
              drive_type: ["fwd"],
              emissions: [0],
              consumption: { urban: [17.0], extra_urban: [12.0], combined: [14.0] },
              eco_label: ["A", "A+"],
              euro_standard: "EURO 6",
              battery: { capacity: 62, range_km: 385 }
            }
          ],
          trims: ["Base", "S", "SV", "SL", "Plus"]
        }
      ]
    },
    Micra: {
      name: "Micra",
      description: "Nissan Micra es un coche subcompacto de Nissan, lanzado en 1983",
      generations: [
        {
          name: "Micra (K13)",
          years: { start: 2017, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["CMF-B"],
          engines: [
            {
              displacement: "1.0",
              fuel_type: "Petrol",
              power_range: [95, 120],
              torque: [150, 180],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [110, 135],
              consumption: { urban: [5.8], extra_urban: [4.2], combined: [5.0] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "S", "SV", "SL", "N-Tech", "Premium"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/nissan.js', 'export default ' + JSON.stringify(nissanData, null, 2) + ';');
console.log('Nissan updated with 5 models');
