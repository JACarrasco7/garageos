const fs = require('fs');

const teslaData = {
  Tesla: {
    Model_3: {
      name: "Model 3",
      description: "Tesla Model 3 es un coche eléctrico compacto de Tesla, lanzado en 2017",
      generations: [
        {
          name: "Mk1",
          years: { start: 2017, end: 2020 },
          type_codes: ["A1"],
          platforms: ["Platform A1"],
          engines: [
            {
              displacement: "Standard",
              fuel_type: "Electric",
              power_range: [283, 353],
              torque: [325, 471],
              transmission: ["Single Speed"],
              drive_type: ["awd"],
              emissions: [0],
              consumption: { urban: [15.1], extra_urban: [13.1], combined: [14.4] },
              eco_label: ["A"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Standard Range Plus", "Long Range", "Performance"]
        },
        {
          name: "Mk2",
          years: { start: 2021, end: null },
          type_codes: ["A2"],
          platforms: ["Platform A2"],
          engines: [
            {
              displacement: "Standard",
              fuel_type: "Electric",
              power_range: [283, 353],
              torque: [325, 471],
              transmission: ["Single Speed"],
              drive_type: ["awd"],
              emissions: [0],
              consumption: { urban: [15.1], extra_urban: [13.1], combined: [14.4] },
              eco_label: ["A"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Standard Range", "Long Range", "Performance"]
        }
      ]
    },
    Model_S: {
      name: "Model S",
      description: "Tesla Model S es un coche eléctrico de lujo de Tesla, lanzado en 2012",
      generations: [
        {
          name: "Mk1",
          years: { start: 2012, end: 2016 },
          type_codes: ["A1"],
          platforms: ["Platform A1"],
          engines: [
            {
              displacement: "Long Range",
              fuel_type: "Electric",
              power_range: [362, 518],
              torque: [600, 900],
              transmission: ["Single Speed"],
              drive_type: ["awd"],
              emissions: [0],
              consumption: { urban: [18.0], extra_urban: [13.0], combined: [15.5] },
              eco_label: ["A"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["60D", "75D", "90D", "P100D"]
        },
        {
          name: "Mk2",
          years: { start: 2016, end: 2020 },
          type_codes: ["A2"],
          platforms: ["Platform A2"],
          engines: [
            {
              displacement: "Long Range",
              fuel_type: "Electric",
              power_range: [362, 518],
              torque: [600, 900],
              transmission: ["Single Speed"],
              drive_type: ["awd"],
              emissions: [0],
              consumption: { urban: [18.0], extra_urban: [13.0], combined: [15.5] },
              eco_label: ["A"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["60D", "75D", "90D", "P100D"]
        },
        {
          name: "Mk3",
          years: { start: 2020, end: null },
          type_codes: ["A3"],
          platforms: ["Platform A3"],
          engines: [
            {
              displacement: "Long Range",
              fuel_type: "Electric",
              power_range: [362, 518],
              torque: [600, 900],
              transmission: ["Single Speed"],
              drive_type: ["awd"],
              emissions: [0],
              consumption: { urban: [18.0], extra_urban: [13.0], combined: [15.5] },
              eco_label: ["A"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["60D", "75D", "90D", "P100D", "Plaid"]
        }
      ]
    },
    Model_X: {
      name: "Model X",
      description: "Tesla Model X es un SUV eléctrico de Tesla, lanzado en 2015",
      generations: [
        {
          name: "Mk1",
          years: { start: 2015, end: 2020 },
          type_codes: ["A1"],
          platforms: ["Platform A1"],
          engines: [
            {
              displacement: "Long Range",
              fuel_type: "Electric",
              power_range: [518, 754],
              torque: [900, 1120],
              transmission: ["Single Speed"],
              drive_type: ["awd"],
              emissions: [0],
              consumption: { urban: [22.0], extra_urban: [18.0], combined: [20.0] },
              eco_label: ["A"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["70D", "75D", "90D", "P90D"]
        },
        {
          name: "Mk2",
          years: { start: 2020, end: null },
          type_codes: ["A2"],
          platforms: ["Platform A2"],
          engines: [
            {
              displacement: "Long Range",
              fuel_type: "Electric",
              power_range: [518, 754],
              torque: [900, 1120],
              transmission: ["Single Speed"],
              drive_type: ["awd"],
              emissions: [0],
              consumption: { urban: [22.0], extra_urban: [18.0], combined: [20.0] },
              eco_label: ["A"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Long Range", "Plaid"]
        }
      ]
    },
    Model_Y: {
      name: "Model Y",
      description: "Tesla Model Y es un SUV eléctrico compacto de Tesla, lanzado en 2020",
      generations: [
        {
          name: "Mk1",
          years: { start: 2020, end: null },
          type_codes: ["A1"],
          platforms: ["Platform A1"],
          engines: [
            {
              displacement: "Standard",
              fuel_type: "Electric",
              power_range: [325, 384],
              torque: [471, 550],
              transmission: ["Single Speed"],
              drive_type: ["awd"],
              emissions: [0],
              consumption: { urban: [14.0], extra_urban: [12.0], combined: [13.0] },
              eco_label: ["A"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Standard Range", "Long Range", "Performance"]
        }
      ]
    },
    Cybertruck: {
      name: "Cybertruck",
      description: "Tesla Cybertruck es un pickup eléctrico de Tesla, anunciado en 2019",
      generations: [
        {
          name: "Mk1",
          years: { start: 2023, end: null },
          type_codes: ["A1"],
          platforms: ["Platform A1"],
          engines: [
            {
              displacement: "Tri Motor",
              fuel_type: "Electric",
              power_range: [500, 800],
              torque: [1000, 1200],
              transmission: ["Single Speed"],
              drive_type: ["awd"],
              emissions: [0],
              consumption: { urban: [25.0], extra_urban: [20.0], combined: [22.0] },
              eco_label: ["A"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Single Motor", "Dual Motor", "Tri Motor"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/tesla.js', 'export default ' + JSON.stringify(teslaData, null, 2) + ';');
console.log('Tesla file updated with realistic electric vehicle data');