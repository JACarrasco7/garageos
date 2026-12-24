const fs = require('fs');

// Update BMW with more models and detailed specs
const bmwData = {
  BMW: {
    "3 Series": {
      name: "3 Series",
      description: "BMW 3 Series es una serie de coches sedán de BMW, lanzada en 1975",
      generations: [
        {
          name: "G20 (2019-Present)",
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
              euro_standard: "EURO 6",
              power_details: {
                "330i": [255],
                "340i": [320],
                "M340i": [382]
              }
            }
          ],
          trims: ["Base", "Sport", "Luxury", "M Sport", "M3", "M4", "M4 CS", "330i", "340i", "M340i"]
        },
        {
          name: "F30/F31/F34 (2012-2019)",
          years: { start: 2012, end: 2019 },
          type_codes: ["A1", "A2"],
          platforms: ["F30"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "TwinPower Turbo",
              power_range: [184, 320],
              torque: [290, 450],
              transmission: ["6MT", "8AT"],
              drive_type: ["rwd", "awd"],
              emissions: [165, 220],
              consumption: { urban: [9.0], extra_urban: [6.5], combined: [7.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["328i", "335i", "340i", "M3", "M4", "328d", "335d", "335xd"]
        }
      ]
    },
    X3: {
      name: "X3",
      description: "BMW X3 es un SUV compacto de BMW, lanzado en 2003",
      generations: [
        {
          name: "G01 (2017-Present)",
          years: { start: 2017, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["Cluster Architecture"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "TwinPower Turbo",
              power_range: [187, 227],
              torque: [257, 350],
              transmission: ["8AT"],
              drive_type: ["fwd", "awd"],
              emissions: [175, 210],
              consumption: { urban: [9.0], extra_urban: [6.5], combined: [7.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "Luxury", "M Sport", "X3 M", "X3 M40i", "xDrive30i", "xDrive30e"]
        },
        {
          name: "F25 (2011-2017)",
          years: { start: 2011, end: 2017 },
          type_codes: ["A1", "A2"],
          platforms: ["F25"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "TwinPower Turbo",
              power_range: [184, 240],
              torque: [280, 350],
              transmission: ["6AT", "8AT"],
              drive_type: ["fwd", "awd"],
              emissions: [165, 200],
              consumption: { urban: [9.5], extra_urban: [7.0], combined: [8.0] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["xDrive28i", "xDrive30i", "xDrive35i", "xDrive40i", "M Performance"]
        }
      ]
    },
    X5: {
      name: "X5",
      description: "BMW X5 es un SUV medio de BMW, lanzado en 2000",
      generations: [
        {
          name: "G05 (2019-Present)",
          years: { start: 2019, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["Cluster Architecture"],
          engines: [
            {
              displacement: "3.0",
              fuel_type: "TwinPower Turbo",
              power_range: [261, 523],
              torque: [500, 750],
              transmission: ["8AT"],
              drive_type: ["awd"],
              emissions: [200, 280],
              consumption: { urban: [11.0], extra_urban: [8.0], combined: [9.5] },
              eco_label: ["E", "F"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["xDrive40i", "xDrive45e", "M50i", "X5 M", "xDrive30e"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/bmw.js', 'export default ' + JSON.stringify(bmwData, null, 2) + ';');
console.log('BMW file updated with enhanced German car data');
