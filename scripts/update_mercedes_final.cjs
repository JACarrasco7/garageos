const fs = require('fs');

// Update Mercedes-Benz with more models and detailed specs
const mercedesData = {
  "Mercedes-Benz": {
    "C-Class": {
      name: "C-Class",
      description: "Mercedes-Benz C-Class es una serie de coches sedán de Mercedes-Benz, lanzada en 1993",
      generations: [
        {
          name: "C-Class (W205)",
          years: { start: 2014, end: 2021 },
          type_codes: ["A1", "A2"],
          platforms: ["WA205"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "Turbo Petrol",
              power_range: [184, 362],
              torque: [258, 500],
              transmission: ["7G-DCT", "9G-TRONIC"],
              drive_type: ["fwd", "4MATIC"],
              emissions: [155, 230],
              consumption: { urban: [9.0], extra_urban: [7.0], combined: [8.0] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6",
              power_details: {
                "C 300": [255],
                "C 300 4MATIC": [255],
                "C 43 AMG": [362],
                "C 63 AMG": [469]
              }
            },
            {
              displacement: "3.0",
              fuel_type: "Biturbo V6",
              power_range: [362, 503],
              torque: [500, 700],
              transmission: ["9G-TRONIC"],
              drive_type: ["fwd", "4MATIC"],
              emissions: [230, 320],
              consumption: { urban: [11.0], extra_urban: [8.0], combined: [9.5] },
              eco_label: ["F", "G"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "Luxury", "AMG Line", "C 300", "C 300 4MATIC", "C 43 AMG", "C 63 AMG"]
        },
        {
          name: "C-Class (W206)",
          years: { start: 2022, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["MMA"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "Turbo Petrol",
              power_range: [255, 302],
              torque: [350, 400],
              transmission: ["8G-TRONIC"],
              drive_type: ["fwd", "4MATIC"],
              emissions: [175, 210],
              consumption: { urban: [8.5], extra_urban: [6.0], combined: [7.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "Luxury", "AMG Line", "C 300", "C 300 4MATIC", "C 43 AMG", "C 63 AMG"]
        }
      ]
    },
    "E-Class": {
      name: "E-Class",
      description: "Mercedes-Benz E-Class es una serie de coches sedán de Mercedes-Benz, lanzada en 1995",
      generations: [
        {
          name: "E-Class (W213)",
          years: { start: 2016, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["E-Class X213"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "Turbo Petrol",
              power_range: [258, 362],
              torque: [350, 500],
              transmission: ["9G-TRONIC"],
              drive_type: ["fwd", "4MATIC"],
              emissions: [185, 230],
              consumption: { urban: [10.0], extra_urban: [7.0], combined: [8.0] },
              eco_label: ["E", "F"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "3.0",
              fuel_type: "Biturbo V6",
              power_range: [362, 503],
              torque: [500, 700],
              transmission: ["9G-TRONIC"],
              drive_type: ["4MATIC"],
              emissions: [230, 320],
              consumption: { urban: [11.0], extra_urban: [8.0], combined: [9.5] },
              eco_label: ["F", "G"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "Luxury", "AMG Line", "E 300", "E 400 4MATIC", "E 53 AMG", "E 63 AMG"]
        }
      ]
    },
    "S-Class": {
      name: "S-Class",
      description: "Mercedes-Benz S-Class es una serie de coches sedán de lujo de Mercedes-Benz, lanzada en 1972",
      generations: [
        {
          name: "S-Class (W222)",
          years: { start: 2013, end: 2020 },
          type_codes: ["A1", "A2"],
          platforms: ["V222"],
          engines: [
            {
              displacement: "3.0",
              fuel_type: "Biturbo V6",
              power_range: [362, 463],
              torque: [500, 700],
              transmission: ["9G-TRONIC"],
              drive_type: ["4MATIC"],
              emissions: [230, 320],
              consumption: { urban: [11.0], extra_urban: [8.0], combined: [9.5] },
              eco_label: ["F", "G"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "4.0",
              fuel_type: "Biturbo V8",
              power_range: [463, 621],
              torque: [700, 900],
              transmission: ["9G-TRONIC"],
              drive_type: ["4MATIC"],
              emissions: [320, 420],
              consumption: { urban: [14.0], extra_urban: [10.0], combined: [12.0] },
              eco_label: ["G", "H"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "Luxury", "AMG Line", "S 400 4MATIC", "S 500 4MATIC", "S 63 AMG"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/mercedes-benz.js', 'export default ' + JSON.stringify(mercedesData, null, 2) + ';');
console.log('Mercedes-Benz updated with 3 models and more engines');
