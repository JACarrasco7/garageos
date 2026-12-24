const fs = require('fs');

// Update Audi with more models and detailed specs
const audiData = {
  Audi: {
    A3: {
      name: "A3",
      description: "Audi A3 es un coche compacto de Audi, lanzado en 1996",
      generations: [
        {
          name: "8V (2013-2020)",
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
            }
          ],
          trims: ["Sportback", "S line", "Sport", "Prestige", "S3", "RS3"]
        },
        {
          name: "8P (2003-2013)",
          years: { start: 2003, end: 2013 },
          type_codes: ["A1", "A2"],
          platforms: ["MQB A0"],
          engines: [
            {
              displacement: "1.8",
              fuel_type: "Turbo Petrol",
              power_range: [150, 200],
              torque: [200, 280],
              transmission: ["5MT", "6MT", "6AT", "S tronic"],
              drive_type: ["fwd", "quattro"],
              emissions: [145, 195],
              consumption: { urban: [8.0], extra_urban: [5.5], combined: [6.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["35 TFSI", "40 TFSI", "50 TFSI", "35 TFSI quattro", "40 TFSI quattro", "50 TFSI quattro", "S3", "RS3"]
        }
      ]
    },
    Q5: {
      name: "Q5",
      description: "Audi Q5 es un SUV compacto de Audi, lanzado en 2008",
      generations: [
        {
          name: "FY (2017-Present)",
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
              euro_standard: "EURO 6",
              power_details: {
                "35 TDI": [150],
                "40 TDI": [190],
                "45 TDI": [231],
                "35 TDI quattro": [150],
                "40 TDI quattro": [190],
                "45 TDI quattro": [231]
              }
            }
          ],
          trims: ["Base", "Sport", "S line", "Prestige", "SQ5", "RS Q5"]
        },
        {
          name: "8R (2008-2017)",
          years: { start: 2008, end: 2017 },
          type_codes: ["A1", "A2"],
          platforms: ["MLB"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "TDI",
              power_range: [140, 211],
              torque: [320, 350],
              transmission: ["6AT", "7AT"],
              drive_type: ["fwd", "quattro"],
              emissions: [135, 185],
              consumption: { urban: [8.5], extra_urban: [6.0], combined: [7.0] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["35 TDI", "40 TDI", "50 TDI", "35 TDI quattro", "40 TDI quattro", "50 TDI quattro", "SQ5"]
        }
      ]
    },
    Q7: {
      name: "Q7",
      description: "Audi Q7 es un SUV medio de Audi, lanzado en 2005",
      generations: [
        {
          name: "FY (2015-Present)",
          years: { start: 2015, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["MLB evo"],
          engines: [
            {
              displacement: "3.0",
              fuel_type: "TDI",
              power_range: [252, 335],
              torque: [500, 700],
              transmission: ["8AT"],
              drive_type: ["quattro"],
              emissions: [210, 280],
              consumption: { urban: [11.0], extra_urban: [8.0], combined: [9.5] },
              eco_label: ["E", "F"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["35 TDI", "40 TDI", "50 TDI", "55 TDI", "SQ7", "RS Q7"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/audi.js', 'export default ' + JSON.stringify(audiData, null, 2) + ';');
console.log('Audi file updated with enhanced German car data');
