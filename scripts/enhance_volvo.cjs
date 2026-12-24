const fs = require('fs');

// Update Volvo with more models
const volvoData = {
  Volvo: {
    XC60: {
      name: "XC60",
      description: "Volvo XC60 es un SUV compacto de Volvo, lanzado en 2008",
      generations: [
        {
          name: "XC60 (C45)",
          years: { start: 2018, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["SPA"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "Petrol",
              power_range: [190, 250],
              torque: [300, 350],
              transmission: ["8-Speed AT"],
              drive_type: ["fwd", "awd"],
              emissions: [175, 200],
              consumption: { urban: [9.0], extra_urban: [6.5], combined: [7.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Momentum", "R-Design", "Inscription", "Polestar Engineered"]
        }
      ]
    },
    XC90: {
      name: "XC90",
      description: "Volvo XC90 es un SUV de gran tamaño de Volvo, lanzado en 2002",
      generations: [
        {
          name: "XC90 (T8)",
          years: { start: 2015, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["SPA"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "Twin Engine PHEV",
              power_range: [300, 400],
              torque: [500, 650],
              transmission: ["8-Speed AT"],
              drive_type: ["awd"],
              emissions: [50, 75],
              consumption: { urban: [2.5], extra_urban: [1.8], combined: [2.1] },
              eco_label: ["A", "B"],
              euro_standard: "EURO 6",
              battery: { capacity: 11.6, range_km: 50 }
            }
          ],
          trims: ["Momentum", "R-Design", "Inscription", "Polestar Engineered"]
        }
      ]
    },
    S60: {
      name: "S60",
      description: "Volvo S60 es un berlina mediana de Volvo, lanzado en 2000",
      generations: [
        {
          name: "S60 (2018-Present)",
          years: { start: 2018, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["SPA"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "Petrol",
              power_range: [250, 316],
              torque: [350, 400],
              transmission: ["8-Speed AT"],
              drive_type: ["fwd", "awd"],
              emissions: [165, 195],
              consumption: { urban: [9.0], extra_urban: [6.0], combined: [7.0] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Momentum", "R-Design", "Inscription", "Polestar Engineered"]
        }
      ]
    },
    V60: {
      name: "V60",
      description: "Volvo V60 es una estación de turismo mediana de Volvo, lanzada en 2010",
      generations: [
        {
          name: "V60 (2018-Present)",
          years: { start: 2018, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["SPA"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "Petrol",
              power_range: [250, 316],
              torque: [350, 400],
              transmission: ["8-Speed AT"],
              drive_type: ["fwd", "awd"],
              emissions: [165, 195],
              consumption: { urban: [9.0], extra_urban: [6.0], combined: [7.0] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Momentum", "R-Design", "Inscription", "Polestar Engineered"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/volvo.js', 'export default ' + JSON.stringify(volvoData, null, 2) + ';');
console.log('Volvo updated with 4 models');
