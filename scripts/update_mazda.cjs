const fs = require('fs');

// Update Mazda with realistic Japanese car data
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
    }
  }
};

fs.writeFileSync('database/json/mazda.js', 'export default ' + JSON.stringify(mazdaData, null, 2) + ';');
console.log('Mazda file updated with realistic Japanese car data');
