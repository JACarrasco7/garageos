const fs = require('fs');

// Update Audi with more models and detailed specs
const audiData = {
  Audi: {
    A3: {
      name: "A3",
      description: "Audi A3 es un coche compacto de Audi, lanzado en 1996",
      generations: [
        {
          name: "A3 (8V)",
          years: { start: 2013, end: 2020 },
          type_codes: ["A1", "A2"],
          platforms: ["MQB A0"],
          engines: [
            {
              displacement: "1.4",
              fuel_type: "TSI",
              power_range: [122, 190],
              torque: [200, 258],
              transmission: ["5MT", "6MT", "6AT", "S tronic"],
              drive_type: ["fwd", "quattro"],
              emissions: [115, 145],
              consumption: { urban: [6.5], extra_urban: [4.8], combined: [5.5] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6",
              power_details: {
                "35 TFSI": [150],
                "40 TFSI": [190],
                "35 TFSI quattro": [150],
                "40 TFSI quattro": [190]
              }
            },
            {
              displacement: "2.0",
              fuel_type: "TDI",
              power_range: [150, 190],
              torque: [320, 400],
              transmission: ["6AT", "S tronic"],
              drive_type: ["fwd", "quattro"],
              emissions: [135, 165],
              consumption: { urban: [7.0], extra_urban: [5.0], combined: [5.8] },
              eco_label: ["C", "D"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Sportback", "S line", "Sport", "Prestige", "S3", "RS3"]
        },
        {
          name: "A3 (8Y)",
          years: { start: 2020, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["MQB A0"],
          engines: [
            {
              displacement: "1.5",
              fuel_type: "TSI",
              power_range: [150, 200],
              torque: [250, 320],
              transmission: ["6AT", "S tronic"],
              drive_type: ["fwd", "quattro"],
              emissions: [135, 175],
              consumption: { urban: [6.5], extra_urban: [4.8], combined: [5.5] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Sportback", "S line", "Sport", "Prestige", "S3", "RS3"]
        }
      ]
    },
    Q5: {
      name: "Q5",
      description: "Audi Q5 es un SUV compacto de Audi, lanzado en 2008",
      generations: [
        {
          name: "Q5 (FY)",
          years: { start: 2017, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["MLB evo"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "TDI",
              power_range: [150, 225],
              torque: [320, 450],
              transmission: ["7AT", "S tronic"],
              drive_type: ["fwd", "quattro"],
              emissions: [145, 195],
              consumption: { urban: [8.0], extra_urban: [5.5], combined: [6.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "3.0",
              fuel_type: "TDI",
              power_range: [231, 340],
              torque: [500, 700],
              transmission: ["8AT", "S tronic"],
              drive_type: ["quattro"],
              emissions: [195, 230],
              consumption: { urban: [9.5], extra_urban: [6.5], combined: [7.8] },
              eco_label: ["E", "F"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "S line", "Prestige", "SQ5", "RS Q5"]
        }
      ]
    },
    Q7: {
      name: "Q7",
      description: "Audi Q7 es un SUV de gran tamaño de Audi, lanzado en 2005",
      generations: [
        {
          name: "Q7 (FY)",
          years: { start: 2015, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["MLB evo"],
          engines: [
            {
              displacement: "3.0",
              fuel_type: "TDI",
              power_range: [231, 340],
              torque: [500, 700],
              transmission: ["8AT", "S tronic"],
              drive_type: ["quattro"],
              emissions: [195, 230],
              consumption: { urban: [9.5], extra_urban: [6.5], combined: [7.8] },
              eco_label: ["E", "F"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "4.0",
              fuel_type: "TDI",
              power_range: [335, 435],
              torque: [700, 900],
              transmission: ["8AT", "S tronic"],
              drive_type: ["quattro"],
              emissions: [260, 320],
              consumption: { urban: [12.0], extra_urban: [8.5], combined: [10.0] },
              eco_label: ["F", "G"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "S line", "Prestige", "SQ7", "RS Q7"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/audi.js', 'export default ' + JSON.stringify(audiData, null, 2) + ';');
console.log('Audi updated with 3 models and more engines');
