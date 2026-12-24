const fs = require('fs');

// Update Mazda with more models and detailed specs
const mazdaData = {
  Mazda: {
    Mazda3: {
      name: "Mazda3",
      description: "Mazda Mazda3 es un coche familiar compacto de Mazda, lanzado en 1998",
      generations: [
        {
          name: "Mazda3 (CB)",
          years: { start: 2019, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["CC", "CS"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "Skyactiv-G",
              power_range: [155, 186],
              torque: [200, 250],
              transmission: ["6MT", "6AT"],
              drive_type: ["fwd", "awd"],
              emissions: [155, 175],
              consumption: { urban: [8.5], extra_urban: [5.8], combined: [6.8] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "Grand Touring", "Signature", "Turbo", "Turbo Premium"]
        }
      ]
    },
    "CX-5": {
      name: "CX-5",
      description: "Mazda CX-5 es un SUV compacto de Mazda, lanzado en 2012",
      generations: [
        {
          name: "CX-5 (KF)",
          years: { start: 2022, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["KF"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "Skyactiv-G",
              power_range: [187, 227],
              torque: [250, 320],
              transmission: ["6AT"],
              drive_type: ["fwd", "awd"],
              emissions: [175, 210],
              consumption: { urban: [9.0], extra_urban: [6.5], combined: [7.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "Touring", "Grand Touring", "Signature", "Phev"]
        }
      ]
    },
    "CX-30": {
      name: "CX-30",
      description: "Mazda CX-30 es un SUV subcompacto de Mazda, lanzado en 2019",
      generations: [
        {
          name: "CX-30 (2019-Present)",
          years: { start: 2019, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["CC"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "Skyactiv-G",
              power_range: [155, 186],
              torque: [200, 250],
              transmission: ["6AT"],
              drive_type: ["fwd", "awd"],
              emissions: [155, 175],
              consumption: { urban: [8.5], extra_urban: [5.8], combined: [6.8] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "Touring", "Grand Touring", "Signature", "Turbo"]
        }
      ]
    },
    "MX-5": {
      name: "MX-5",
      description: "Mazda MX-5 es un coche deportivo roadster de Mazda, lanzado en 1989",
      generations: [
        {
          name: "MX-5 (ND)",
          years: { start: 2015, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["NC"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "Skyactiv-G",
              power_range: [155, 181],
              torque: [200, 212],
              transmission: ["6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [135, 155],
              consumption: { urban: [8.0], extra_urban: [5.5], combined: [6.2] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Club", "Sport", "Grand Touring", "Signature"]
        }
      ]
    },
    "CX-9": {
      name: "CX-9",
      description: "Mazda CX-9 es un SUV de tres filas de asientos de Mazda, lanzado en 2007",
      generations: [
        {
          name: "CX-9 (2021-Present)",
          years: { start: 2021, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["KF"],
          engines: [
            {
              displacement: "2.5",
              fuel_type: "Skyactiv-G",
              power_range: [227, 256],
              torque: [320, 350],
              transmission: ["6AT"],
              drive_type: ["fwd", "awd"],
              emissions: [210, 250],
              consumption: { urban: [11.0], extra_urban: [8.0], combined: [9.5] },
              eco_label: ["E", "F"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "Touring", "Grand Touring", "Signature", "Phev"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/mazda.js', 'export default ' + JSON.stringify(mazdaData, null, 2) + ';');
console.log('Mazda updated with 5 models');
