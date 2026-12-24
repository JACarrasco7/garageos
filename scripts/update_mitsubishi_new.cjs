const fs = require('fs');

// Update Mitsubishi with more models and detailed specs
const mitsubishiData = {
  Mitsubishi: {
    Lancer: {
      name: "Lancer",
      description: "Mitsubishi Lancer es un coche familiar compacto de Mitsubishi, lanzado en 1972",
      generations: [
        {
          name: "Lancer (CA)",
          years: { start: 2015, end: 2022 },
          type_codes: ["A1", "A2"],
          platforms: ["CA"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "Petrol",
              power_range: [150, 168],
              torque: [200, 220],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd", "awd"],
              emissions: [165, 185],
              consumption: { urban: [9.0], extra_urban: [6.5], combined: [7.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "GLS", "GSR", "Sport", "RS"]
        }
      ]
    },
    Outlander: {
      name: "Outlander",
      description: "Mitsubishi Outlander es un SUV familiar de Mitsubishi, lanzado en 1998",
      generations: [
        {
          name: "Outlander (PHEV)",
          years: { start: 2022, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["PHEV"],
          engines: [
            {
              displacement: "2.4",
              fuel_type: "Hybrid",
              power_range: [222],
              torque: [350],
              transmission: ["6AT"],
              drive_type: ["awd"],
              emissions: [35],
              consumption: { urban: [2.5], extra_urban: [2.0], combined: [2.2] },
              eco_label: ["A"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "GLS", "Sport", "GT", "PHEV"]
        }
      ]
    },
    Eclipse: {
      name: "Eclipse",
      description: "Mitsubishi Eclipse es un coche deportivo de Mitsubishi, lanzado en 1989",
      generations: [
        {
          name: "Eclipse (GS)",
          years: { start: 1995, end: 2005 },
          type_codes: ["A1", "A2"],
          platforms: ["GS"],
          engines: [
            {
              displacement: "3.0",
              fuel_type: "V6",
              power_range: [200, 240],
              torque: [260, 300],
              transmission: ["5MT", "6MT"],
              drive_type: ["fwd"],
              emissions: [220, 260],
              consumption: { urban: [12.0], extra_urban: [8.5], combined: [10.0] },
              eco_label: ["E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "GS", "GT", "GS-T", "GT-S", "Spyder"]
        }
      ]
    },
    Pajero: {
      name: "Pajero",
      description: "Mitsubishi Pajero es un SUV de gran tamaño de Mitsubishi, lanzado en 1982",
      generations: [
        {
          name: "Pajero (2015-Present)",
          years: { start: 2015, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["Pajero"],
          engines: [
            {
              displacement: "3.5",
              fuel_type: "Petrol",
              power_range: [280, 350],
              torque: [350, 450],
              transmission: ["6AT", "8AT"],
              drive_type: ["awd"],
              emissions: [280, 350],
              consumption: { urban: [14.0], extra_urban: [10.0], combined: [12.0] },
              eco_label: ["F", "G"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "GLS", "GSR", "Sport", "Super Shop", "PHEV"]
        }
      ]
    },
    Delica: {
      name: "Delica",
      description: "Mitsubishi Delica es una furgoneta comercial de Mitsubishi, lanzada en 1985",
      generations: [
        {
          name: "Delica (2015-Present)",
          years: { start: 2015, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["Delica"],
          engines: [
            {
              displacement: "2.4",
              fuel_type: "Diesel",
              power_range: [150, 180],
              torque: [350, 400],
              transmission: ["6MT", "6AT"],
              drive_type: ["awd"],
              emissions: [180, 220],
              consumption: { urban: [10.0], extra_urban: [8.0], combined: [9.0] },
              eco_label: ["E", "F"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "GLS", "GSR", "Super Shop", "Van"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/mitsubishi.js', 'export default ' + JSON.stringify(mitsubishiData, null, 2) + ';');
console.log('Mitsubishi updated with 5 models');
