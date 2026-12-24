const fs = require('fs');

// Update Alfa Romeo with realistic sports car data
const alfaRomeoData = {
  "Alfa Romeo": {
    Giulia: {
      name: "Giulia",
      description: "Alfa Romeo Giulia es un coche sedán de Alfa Romeo, lanzado en 2016",
      generations: [
        {
          name: "Giulia (952)",
          years: { start: 2016, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["GA-G"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "Petrol",
              power_range: [207, 285],
              torque: [300, 400],
              transmission: ["8-Speed AT"],
              drive_type: ["fwd", "awd"],
              emissions: [185, 205],
              consumption: { urban: [9.0], extra_urban: [6.5], combined: [8.0] },
              eco_label: ["E", "F"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "2.2",
              fuel_type: "Petrol",
              power_range: [237, 306],
              torque: [350, 450],
              transmission: ["8-Speed AT"],
              drive_type: ["awd"],
              emissions: [200, 220],
              consumption: { urban: [10.0], extra_urban: [7.5], combined: [9.0] },
              eco_label: ["F", "G"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "5.0",
              fuel_type: "Petrol",
              power_range: [405, 511],
              torque: [500, 600],
              transmission: ["8-Speed AT"],
              drive_type: ["rwd"],
              emissions: [240, 260],
              consumption: { urban: [12.0], extra_urban: [9.0], combined: [10.5] },
              eco_label: ["G", "H"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Ti", "Super", "Speciale", "Quadrifoglio"]
        }
      ]
    },
    Stelvio: {
      name: "Stelvio",
      description: "Alfa Romeo Stelvio es un SUV de Alfa Romeo, lanzado en 2017",
      generations: [
        {
          name: "Stelvio (953)",
          years: { start: 2017, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["GA-G"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "Petrol",
              power_range: [280, 320],
              torque: [400, 500],
              transmission: ["8-Speed AT"],
              drive_type: ["awd"],
              emissions: [200, 220],
              consumption: { urban: [10.5], extra_urban: [8.0], combined: [9.0] },
              eco_label: ["F", "G"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "Quadrifoglio"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/alfa_romeo.js', 'export default ' + JSON.stringify(alfaRomeoData, null, 2) + ';');
console.log('Alfa Romeo file updated with realistic sports car data');
