const fs = require('fs');

// Update Peugeot with more models and detailed specs
const peugeotData = {
  Peugeot: {
    "208": {
      name: "208",
      description: "Peugeot 208 es un coche compacto de Peugeot, lanzado en 2012",
      generations: [
        {
          name: "208 (RCZ)",
          years: { start: 2012, end: 2019 },
          type_codes: ["A1", "A2"],
          platforms: ["PSA EMP2"],
          engines: [
            {
              displacement: "1.2",
              fuel_type: "PureTech",
              power_range: [75, 155],
              torque: [150, 250],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [110, 145],
              consumption: { urban: [5.8], extra_urban: [4.2], combined: [5.0] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Active", "Allure", "GT Line", "GT", "RCZ"]
        }
      ]
    },
    308: {
      name: "308",
      description: "Peugeot 308 es un coche familiar compacto de Peugeot, lanzado en 2007",
      generations: [
        {
          name: "308 (GT)",
          years: { start: 2013, end: 2020 },
          type_codes: ["A1", "A2"],
          platforms: ["PSA EMP2"],
          engines: [
            {
              displacement: "1.2",
              fuel_type: "PureTech",
              power_range: [110, 180],
              torque: [205, 250],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [115, 165],
              consumption: { urban: [6.0], extra_urban: [4.5], combined: [5.2] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Active", "Allure", "GT Line", "GT", "GTC"]
        }
      ]
    },
    2008: {
      name: "2008",
      description: "Peugeot 2008 es un SUV subcompacto de Peugeot, lanzado en 2013",
      generations: [
        {
          name: "2008 (2020-Present)",
          years: { start: 2020, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["PSA EMP2"],
          engines: [
            {
              displacement: "1.2",
              fuel_type: "PureTech",
              power_range: [100, 155],
              torque: [205, 250],
              transmission: ["6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [115, 145],
              consumption: { urban: [6.0], extra_urban: [4.5], combined: [5.2] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Active", "Allure", "GT Line", "GT"]
        }
      ]
    },
    3008: {
      name: "3008",
      description: "Peugeot 3008 es un SUV compacto de Peugeot, lanzado en 2009",
      generations: [
        {
          name: "3008 (2021-Present)",
          years: { start: 2021, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["PSA EMP2"],
          engines: [
            {
              displacement: "1.2",
              fuel_type: "PureTech",
              power_range: [130, 225],
              torque: [230, 320],
              transmission: ["6MT", "6AT", "8AT"],
              drive_type: ["fwd", "4x4"],
              emissions: [135, 185],
              consumption: { urban: [7.5], extra_urban: [5.5], combined: [6.5] },
              eco_label: ["C", "D"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Active", "Allure", "GT Line", "GT", "GTC"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/peugeot.js', 'export default ' + JSON.stringify(peugeotData, null, 2) + ';');
console.log('Peugeot updated with 4 models');
