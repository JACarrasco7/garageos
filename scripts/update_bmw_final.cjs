const fs = require('fs');

// Update BMW with more models and detailed specs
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
              euro_standard: "EURO 6",
              power_details: {
                "330i": [255],
                "340i": [320],
                "M340i": [382]
              }
            },
            {
              displacement: "3.0",
              fuel_type: "TwinPower Turbo",
              power_range: [473, 503],
              torque: [600, 650],
              transmission: ["8AT"],
              drive_type: ["rwd", "awd"],
              emissions: [280, 320],
              consumption: { urban: [12.0], extra_urban: [8.5], combined: [10.5] },
              eco_label: ["G", "H"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "Luxury", "M Sport", "M3", "M4", "M4 CS", "330i", "340i", "M340i"]
        },
        {
          name: "3 Series (F30)",
          years: { start: 2012, end: 2019 },
          type_codes: ["A1", "A2"],
          platforms: ["F30"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "TwinPower Turbo",
              power_range: [184, 248],
              torque: [257, 350],
              transmission: ["6MT", "8AT"],
              drive_type: ["rwd", "awd"],
              emissions: [165, 210],
              consumption: { urban: [9.0], extra_urban: [6.5], combined: [7.5] },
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
            },
            {
              displacement: "3.0",
              fuel_type: "TwinPower Turbo",
              power_range: [355, 382],
              torque: [500, 550],
              transmission: ["8AT"],
              drive_type: ["awd"],
              emissions: [230, 260],
              consumption: { urban: [11.0], extra_urban: [8.0], combined: [9.5] },
              eco_label: ["F", "G"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "Luxury", "M Sport", "X3 M", "X3 M40i"]
        }
      ]
    },
    X5: {
      name: "X5",
      description: "BMW X5 es un SUV de gran tamaño de BMW, lanzado en 2000",
      generations: [
        {
          name: "X5 (G05)",
          years: { start: 2019, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["Cluster Architecture"],
          engines: [
            {
              displacement: "3.0",
              fuel_type: "TwinPower Turbo",
              power_range: [248, 335],
              torque: [450, 550],
              transmission: ["8AT"],
              drive_type: ["awd"],
              emissions: [210, 260],
              consumption: { urban: [10.5], extra_urban: [7.5], combined: [9.0] },
              eco_label: ["E", "F"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "4.4",
              fuel_type: "TwinPower Turbo V8",
              power_range: [456, 523],
              torque: [700, 750],
              transmission: ["8AT"],
              drive_type: ["awd"],
              emissions: [320, 380],
              consumption: { urban: [14.0], extra_urban: [9.5], combined: [12.0] },
              eco_label: ["G", "H"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "Luxury", "M Sport", "X5 M", "X5 M Performance"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/bmw.js', 'export default ' + JSON.stringify(bmwData, null, 2) + ';');
console.log('BMW updated with 3 models and more engines');
