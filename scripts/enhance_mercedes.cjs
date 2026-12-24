const fs = require('fs');

// Update Mercedes-Benz with more models and detailed specs
const mercedesData = {
  "Mercedes-Benz": {
    "C-Class": {
      name: "C-Class",
      description: "Mercedes-Benz C-Class es una serie de coches sedán de Mercedes-Benz, lanzada en 1993",
      generations: [
        {
          name: "W205 (2014-2021)",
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
              consumption: { urban: [9.0], extra_urban: [6.5], combined: [7.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6",
              power_details: {
                "C 300": [255],
                "C 300 4MATIC": [255],
                "C 43 AMG": [362],
                "C 63 AMG": [469]
              }
            }
          ],
          trims: ["Base", "Sport", "Luxury", "AMG Line", "C 300", "C 300 4MATIC", "C 43 AMG", "C 63 AMG"]
        },
        {
          name: "W202/W203 (1993-2007)",
          years: { start: 1993, end: 2007 },
          type_codes: ["A1", "A2"],
          platforms: ["W202", "W203"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "Petrol",
              power_range: [150, 250],
              torque: [200, 350],
              transmission: ["4-Speed AT", "5-Speed AT", "7-Speed AT"],
              drive_type: ["fwd", "4MATIC"],
              emissions: [180, 250],
              consumption: { urban: [10.0], extra_urban: [7.0], combined: [8.0] },
              eco_label: ["E", "F"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["C 180", "C 200", "C 230", "C 280", "C 300", "C 320", "C 350", "C 55 AMG", "C 63 AMG"]
        }
      ]
    },
    "E-Class": {
      name: "E-Class",
      description: "Mercedes-Benz E-Class es una serie de coches sedán de Mercedes-Benz, lanzada en 1995",
      generations: [
        {
          name: "W213 (2016-Present)",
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
              euro_standard: "EURO 6",
              power_details: {
                "E 300": [258],
                "E 350": [300],
                "E 400 4MATIC": [362],
                "E 53 AMG": [429],
                "E 63 AMG": [639]
              }
            }
          ],
          trims: ["Base", "Sport", "Luxury", "AMG Line", "E 300", "E 350", "E 400 4MATIC", "E 53 AMG", "E 63 AMG", "E 450 4MATIC"]
        },
        {
          name: "W211 (2002-2009)",
          years: { start: 2002, end: 2009 },
          type_codes: ["A1", "A2"],
          platforms: ["W211"],
          engines: [
            {
              displacement: "3.0",
              fuel_type: "Turbo Petrol",
              power_range: [354, 507],
              torque: [500, 600],
              transmission: ["5-Speed AT", "7-Speed AT", "7G-TRONIC"],
              drive_type: ["fwd", "4MATIC"],
              emissions: [220, 320],
              consumption: { urban: [12.0], extra_urban: [9.0], combined: [10.5] },
              eco_label: ["F", "G"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["E 320", "E 350", "E 500", "E 55 AMG", "E 63 AMG", "E 200 CDI", "E 250 CDI", "E 320 CDI", "E 500 CDI"]
        }
      ]
    },
    "S-Class": {
      name: "S-Class",
      description: "Mercedes-Benz S-Class es una serie de coches de lujo de Mercedes-Benz, lanzada en 1972",
      generations: [
        {
          name: "W222 (2013-Present)",
          years: { start: 2013, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["W222"],
          engines: [
            {
              displacement: "3.0",
              fuel_type: "Turbo Petrol",
              power_range: [362, 639],
              torque: [500, 900],
              transmission: ["9G-TRONIC"],
              drive_type: ["fwd", "4MATIC"],
              emissions: [200, 320],
              consumption: { urban: [12.0], extra_urban: [8.5], combined: [10.0] },
              eco_label: ["F", "G"],
              euro_standard: "EURO 6",
              power_details: {
                "S 400": [333],
                "S 500": [469],
                "S 560": [571],
                "S 63 AMG": [639],
                "S 500 e": [362]
              }
            }
          ],
          trims: ["Base", "Sport", "Luxury", "AMG Line", "S 400", "S 500", "S 560", "S 63 AMG", "S 500 e", "Maybach S 500", "Maybach S 580"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/mercedes-benz.js', 'export default ' + JSON.stringify(mercedesData, null, 2) + ';');
console.log('Mercedes-Benz file updated with enhanced luxury car data');
