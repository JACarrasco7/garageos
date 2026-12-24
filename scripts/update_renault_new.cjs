const fs = require('fs');

// Update Renault with more models and detailed specs
const renaultData = {
  Renault: {
    Clio: {
      name: "Clio",
      description: "Renault Clio es un coche compacto de Renault, lanzado en 1990",
      generations: [
        {
          name: "Clio (IV)",
          years: { start: 2012, end: 2020 },
          type_codes: ["A1", "A2"],
          platforms: ["Renault-Nissan B0"],
          engines: [
            {
              displacement: "1.2",
              fuel_type: "Energy TCe",
              power_range: [75, 140],
              torque: [150, 205],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [110, 145],
              consumption: { urban: [5.8], extra_urban: [4.2], combined: [5.0] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Play", "Life", "Intens", "Zen", "Signature", "GT Line", "RS"]
        }
      ]
    },
    Megane: {
      name: "Megane",
      description: "Renault Megane es un coche familiar compacto de Renault, lanzado en 1996",
      generations: [
        {
          name: "Megane (IV)",
          years: { start: 2016, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["Renault-Nissan B0"],
          engines: [
            {
              displacement: "1.3",
              fuel_type: "Energy TCe",
              power_range: [130, 160],
              torque: [205, 250],
              transmission: ["6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [125, 165],
              consumption: { urban: [6.0], extra_urban: [4.5], combined: [5.2] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Zen", "Intens", "Signature", "GT Line", "RS"]
        }
      ]
    },
    Captur: {
      name: "Captur",
      description: "Renault Captur es un SUV subcompacto de Renault, lanzado en 2013",
      generations: [
        {
          name: "Captur (2020-Present)",
          years: { start: 2020, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["Renault-Nissan B0"],
          engines: [
            {
              displacement: "1.3",
              fuel_type: "Energy TCe",
              power_range: [115, 160],
              torque: [205, 250],
              transmission: ["6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [120, 165],
              consumption: { urban: [6.0], extra_urban: [4.5], combined: [5.2] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Play", "Life", "Intens", "Zen", "Signature", "GT Line"]
        }
      ]
    },
    Kadjar: {
      name: "Kadjar",
      description: "Renault Kadjar es un SUV compacto de Renault, lanzado en 2015",
      generations: [
        {
          name: "Kadjar (2015-2021)",
          years: { start: 2015, end: 2021 },
          type_codes: ["A1", "A2"],
          platforms: ["Renault-Nissan CMF-C"],
          engines: [
            {
              displacement: "1.3",
              fuel_type: "Energy TCe",
              power_range: [140, 160],
              torque: [250, 260],
              transmission: ["6AT"],
              drive_type: ["fwd", "awd"],
              emissions: [135, 165],
              consumption: { urban: [7.5], extra_urban: [5.5], combined: [6.5] },
              eco_label: ["C", "D"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Play", "Life", "Intens", "Zen", "Signature", "GT Line"]
        }
      ]
    },
    Arkana: {
      name: "Arkana",
      description: "Renault Arkana es un SUV coupe de Renault, lanzado en 2020",
      generations: [
        {
          name: "Arkana (2020-Present)",
          years: { start: 2020, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["Renault-Nissan B0"],
          engines: [
            {
              displacement: "1.3",
              fuel_type: "Energy TCe",
              power_range: [140, 160],
              torque: [250, 260],
              transmission: ["6AT"],
              drive_type: ["fwd"],
              emissions: [135, 165],
              consumption: { urban: [7.5], extra_urban: [5.5], combined: [6.5] },
              eco_label: ["C", "D"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Play", "Life", "Intens", "Zen", "Signature", "GT Line"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/renault.js', 'export default ' + JSON.stringify(renaultData, null, 2) + ';');
console.log('Renault updated with 5 models');
