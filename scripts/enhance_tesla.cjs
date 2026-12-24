const fs = require('fs');

// Update all brands with more models and detailed technical specs
const enhancedData = {
  Tesla: {
    Model_3: {
      name: "Model 3",
      description: "Tesla Model 3 es un coche eléctrico compacto de Tesla, lanzado en 2017",
      generations: [
        {
          name: "Mk1 (2017-2020)",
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
              euro_standard: "EURO 6",
              battery_capacity: "50-82 kWh",
              range: "353-580 km (WLTP)",
              acceleration: "5.6-3.1s (0-100 km/h)"
            }
          ],
          trims: ["Standard Range Plus", "Long Range", "Performance"]
        },
        {
          name: "Mk2 (2021-Present)",
          years: { start: 2021, end: null },
          type_codes: ["A2"],
          platforms: ["Platform A2"],
          engines: [
            {
              displacement: "Standard",
              fuel_type: "Electric",
              power_range: [283, 450],
              torque: [471, 600],
              transmission: ["Single Speed"],
              drive_type: ["awd"],
              emissions: [0],
              consumption: { urban: [14.5], extra_urban: [12.5], combined: [13.5] },
              eco_label: ["A"],
              euro_standard: "EURO 6",
              battery_capacity: "50-82 kWh",
              range: "448-673 km (WLTP)",
              acceleration: "4.2-3.1s (0-100 km/h)"
            }
          ],
          trims: ["Standard Range", "Long Range", "Performance", "Plaid"]
        }
      ]
    },
    Model_S: {
      name: "Model S",
      description: "Tesla Model S es un coche eléctrico de lujo de Tesla, lanzado en 2012",
      generations: [
        {
          name: "Mk1 (2012-2016)",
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
              euro_standard: "EURO 6",
              battery_capacity: "60-90 kWh",
              range: "333-502 km (WLTP)",
              acceleration: "4.4-2.5s (0-100 km/h)"
            }
          ],
          trims: ["60D", "75D", "90D", "P90D"]
        },
        {
          name: "Mk2 (2016-2020)",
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
              euro_standard: "EURO 6",
              battery_capacity: "75-100 kWh",
              range: [390, 548],
              acceleration: "4.2-2.5s (0-100 km/h)"
            }
          ],
          trims: ["60D", "75D", "90D", "P100D"]
        },
        {
          name: "Mk3 (2020-Present)",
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
              consumption: { urban: [17.5], extra_urban: [12.5], combined: [15.0] },
              eco_label: ["A"],
              euro_standard: "EURO 6",
              battery_capacity: "75-100 kWh",
              range: "390-548 km (WLTP)",
              acceleration: "4.2-2.5s (0-100 km/h)"
            },
            {
              displacement: "Plaid",
              fuel_type: "Electric",
              power_range: [1020],
              torque: [1050],
              transmission: ["Single Speed"],
              drive_type: ["awd"],
              emissions: [0],
              consumption: { urban: [20.0], extra_urban: [15.0], combined: [17.5] },
              eco_label: ["A"],
              euro_standard: "EURO 6",
              battery_capacity: "100 kWh",
              range: "515 km (WLTP)",
              acceleration: "2.1s (0-100 km/h)"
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
          name: "Mk1 (2015-2020)",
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
              euro_standard: "EURO 6",
              battery_capacity: "75-100 kWh",
              range: "418-574 km (WLTP)",
              acceleration: "4.8-2.5s (0-100 km/h)"
            }
          ],
          trims: ["70D", "75D", "90D", "P90D"]
        },
        {
          name: "Mk2 (2020-Present)",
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
              consumption: { urban: [21.5], extra_urban: [17.0], combined: [19.5] },
              eco_label: ["A"],
              euro_standard: "EURO 6",
              battery_capacity: "75-100 kWh",
              range: "430-574 km (WLTP)",
              acceleration: ["4.7s", "2.5s"]
            }
          ],
          trims: ["Long Range", "Performance", "Plaid"]
        }
      ]
    },
    Model_Y: {
      name: "Model Y",
      description: "Tesla Model Y es un SUV eléctrico compacto de Tesla, lanzado en 2020",
      generations: [
        {
          name: "Mk1 (2020-Present)",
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
              euro_standard: "EURO 6",
              battery_capacity: "50-75 kWh",
              range: "430-525 km (WLTP)",
              acceleration: "5.0-3.5s (0-100 km/h)"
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
          name: "Mk1 (2023-Present)",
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
              euro_standard: "EURO 6",
              battery_capacity: "100-150 kWh",
              range: "400-640 km (WLTP)",
              acceleration: "6.5-2.9s (0-100 km/h)"
            }
          ],
          trims: ["Single Motor", "Dual Motor", "Tri Motor"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/tesla.js', 'export default ' + JSON.stringify(enhancedData, null, 2) + ';');
console.log('Tesla file updated with enhanced electric vehicle data');
