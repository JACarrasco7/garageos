const fs = require('fs');

// Update Volvo with realistic Swedish car data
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
              eco_label: ["E", "F"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "2.0",
              fuel_type: "Diesel",
              power_range: [150, 190],
              torque: [350, 450],
              transmission: ["8-Speed AT"],
              drive_type: ["fwd", "awd"],
              emissions: [145, 165],
              consumption: { urban: [7.5], extra_urban: [5.5], combined: [6.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "2.0",
              fuel_type: "Hybrid",
              power_range: [315, 400],
              torque: [400, 500],
              transmission: ["8-Speed AT"],
              drive_type: ["awd"],
              emissions: [120, 140],
              consumption: { urban: [6.5], extra_urban: [4.5], combined: [5.5] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "R-Design", "Inscription", "Polestar", "XC40"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/volvo.js', 'export default ' + JSON.stringify(volvoData, null, 2) + ';');
console.log('Volvo file updated with realistic Swedish car data');
