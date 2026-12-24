const fs = require('fs');

// Update Alfa Romeo with more models and detailed specs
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
    },
    Tonale: {
      name: "Tonale",
      description: "Alfa Romeo Tonale es un coche compacto de Alfa Romeo, lanzado en 2022",
      generations: [
        {
          name: "Tonale (2022-Present)",
          years: { start: 2022, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["STLA Small"],
          engines: [
            {
              displacement: "1.5",
              fuel_type: "Petrol",
              power_range: [180, 210],
              torque: [250, 300],
              transmission: ["8-Speed AT"],
              drive_type: ["fwd", "awd"],
              emissions: [165, 195],
              consumption: { urban: [9.0], extra_urban: [6.5], combined: [7.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Ti", "Super", "Speciale", "Quadrifoglio"]
        }
      ]
    },
    "4C": {
      name: "4C",
      description: "Alfa Romeo 4C es un coche deportivo de Alfa Romeo, lanzado en 2013",
      generations: [
        {
          name: "4C (2013-Present)",
          years: { start: 2013, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["GA-L"],
          engines: [
            {
              displacement: "1.8",
              fuel_type: "Turbo Petrol",
              power_range: [240],
              torque: [280],
              transmission: ["6-Speed MT"],
              drive_type: ["rwd"],
              emissions: [190],
              consumption: { urban: [11.0], extra_urban: [8.0], combined: [9.5] },
              eco_label: ["F"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Competizione", "Stradale"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/alfa_romeo.js', 'export default ' + JSON.stringify(alfaRomeoData, null, 2) + ';');
console.log('Alfa Romeo updated with 4 models');
