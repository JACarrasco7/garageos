const fs = require('fs');

// Update Renault with realistic French car data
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
    }
  }
};

fs.writeFileSync('database/json/renault.js', 'export default ' + JSON.stringify(renaultData, null, 2) + ';');
console.log('Renault file updated with realistic French car data');
