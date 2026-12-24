const fs = require('fs');

// Update BMW with realistic German car data
const bmwData = {
  BMW: {
    "3 Series": {
      name: "3 Series",
      description: "BMW 3 Series es una serie de coches sedán de BMW, lanzada en 1975",
      generations: [
        {
          name: "3 Series (G20)",
          years: { start: 2019, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["Cluster Architecture"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "TwinPower Turbo",
              power_range: [255, 382],
              torque: [350, 500],
              transmission: ["6MT", "8AT"],
              drive_type: ["rwd", "awd"],
              emissions: [175, 230],
              consumption: { urban: [9.5], extra_urban: [6.5], combined: [8.0] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "Luxury", "M Sport", "M3", "M4", "M4 CS"]
        }
      ]
    },
    X3: {
      name: "X3",
      description: "BMW X3 es un SUV compacto de BMW, lanzado en 2003",
      generations: [
        {
          name: "X3 (G01)",
          years: { start: 2017, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["Cluster Architecture"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "TwinPower Turbo",
              power_range: [184, 258],
              torque: [257, 350],
              transmission: ["8AT"],
              drive_type: ["fwd", "awd"],
              emissions: [165, 210],
              consumption: { urban: [9.0], extra_urban: [6.5], combined: [7.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "Luxury", "M Sport", "X3 M", "X3 M40i"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/bmw.js', 'export default ' + JSON.stringify(bmwData, null, 2) + ';');
console.log('BMW file updated with realistic German car data');
