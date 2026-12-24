const fs = require('fs');

// Update Opel with more models and detailed specs
const opelData = {
  Opel: {
    Corsa: {
      name: "Corsa",
      description: "Opel Corsa es un coche compacto de Opel, lanzado en 1982",
      generations: [
        {
          name: "Corsa (D)",
          years: { start: 2019, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["GM CPS"],
          engines: [
            {
              displacement: "1.2",
              fuel_type: "Petrol",
              power_range: [90, 130],
              torque: [175, 220],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [110, 145],
              consumption: { urban: [5.8], extra_urban: [4.2], combined: [5.0] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Edition", "Sport", "Ultimate", "GS"]
        }
      ]
    },
    Astra: {
      name: "Astra",
      description: "Opel Astra es un coche familiar compacto de Opel, lanzado en 1991",
      generations: [
        {
          name: "Astra (K)",
          years: { start: 2015, end: 2021 },
          type_codes: ["A1", "A2"],
          platforms: ["GM E216"],
          engines: [
            {
              displacement: "1.4",
              fuel_type: "Petrol",
              power_range: [120, 150],
              torque: [200, 250],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [130, 165],
              consumption: { urban: [6.5], extra_urban: [4.8], combined: [5.5] },
              eco_label: ["C", "D"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "S", "Sport", "Limited", "Ultimate"]
        }
      ]
    },
    Mokka: {
      name: "Mokka",
      description: "Opel Mokka es un SUV subcompacto de Opel, lanzado en 2021",
      generations: [
        {
          name: "Mokka (2021-Present)",
          years: { start: 2021, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["GM CPS+"],
          engines: [
            {
              displacement: "1.2",
              fuel_type: "Petrol",
              power_range: [110, 130],
              torque: [175, 230],
              transmission: ["6MT", "6AT"],
              drive_type: ["fwd", "awd"],
              emissions: [115, 145],
              consumption: { urban: [6.0], extra_urban: [4.5], combined: [5.2] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Edition", "Edition Plus", "Sport", "Ultimate", "GS"]
        }
      ]
    },
    Grandland: {
      name: "Grandland",
      description: "Opel Grandland es un SUV compacto de Opel, lanzado en 2017",
      generations: [
        {
          name: "Grandland (2017-Present)",
          years: { start: 2017, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["GM E216"],
          engines: [
            {
              displacement: "1.2",
              fuel_type: "Petrol",
              power_range: [130, 165],
              torque: [230, 300],
              transmission: ["6MT", "6AT"],
              drive_type: ["fwd", "awd"],
              emissions: [135, 175],
              consumption: { urban: [7.0], extra_urban: [5.0], combined: [5.8] },
              eco_label: ["C", "D"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Edition", "Edition Plus", "Sport", "Ultimate", "GS"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/opel.js', 'export default ' + JSON.stringify(opelData, null, 2) + ';');
console.log('Opel updated with 4 models');
