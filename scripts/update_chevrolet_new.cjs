const fs = require('fs');

// Update Chevrolet with more models and detailed specs
const chevroletData = {
  Chevrolet: {
    Spark: {
      name: "Spark",
      description: "Chevrolet Spark es un coche compacto de Chevrolet, lanzado en 2011",
      generations: [
        {
          name: "Spark (M)",
          years: { start: 2016, end: 2021 },
          type_codes: ["A1", "A2"],
          platforms: ["GM GM2"],
          engines: [
            {
              displacement: "1.4",
              fuel_type: "Petrol",
              power_range: [98, 138],
              torque: [130, 170],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [125, 165],
              consumption: { urban: [7.0], extra_urban: [5.0], combined: [6.0] },
              eco_label: ["C", "D"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["1LT", "2LT", "LS", "1RS", "2RS"]
        }
      ]
    },
    Cruze: {
      name: "Cruze",
      description: "Chevrolet Cruze es un coche familiar compacto de Chevrolet, lanzado en 2008",
      generations: [
        {
          name: "Cruze (T)",
          years: { start: 2015, end: 2019 },
          type_codes: ["A1", "A2"],
          platforms: ["GM GM2"],
          engines: [
            {
              displacement: "1.4",
              fuel_type: "Turbo Petrol",
              power_range: [153, 158],
              torque: [200, 210],
              transmission: ["6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [145, 155],
              consumption: { urban: [8.0], extra_urban: [5.5], combined: [6.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["LS", "1LT", "2LT", "Premier", "RS", "LT"]
        }
      ]
    },
    Malibu: {
      name: "Malibu",
      description: "Chevrolet Malibu es un coche familiar medio de Chevrolet, lanzado en 1961",
      generations: [
        {
          name: "Malibu (2020-Present)",
          years: { start: 2020, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["GM E2"],
          engines: [
            {
              displacement: "1.5",
              fuel_type: "Turbo Petrol",
              power_range: [158, 193],
              torque: [210, 270],
              transmission: ["6AT", "9AT"],
              drive_type: ["fwd"],
              emissions: [155, 185],
              consumption: { urban: [9.0], extra_urban: [6.0], combined: [7.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["LS", "1LT", "2LT", "RS", "Premier", "LT"]
        }
      ]
    },
    Equinox: {
      name: "Equinox",
      description: "Chevrolet Equinox es un SUV compacto de Chevrolet, lanzado en 2010",
      generations: [
        {
          name: "Equinox (2021-Present)",
          years: { start: 2021, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["GM E2"],
          engines: [
            {
              displacement: "1.5",
              fuel_type: "Turbo Petrol",
              power_range: [158, 193],
              torque: [210, 270],
              transmission: ["6AT", "9AT"],
              drive_type: ["fwd", "awd"],
              emissions: [155, 185],
              consumption: { urban: [9.0], extra_urban: [6.0], combined: [7.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["LS", "1LT", "2LT", "RS", "Premier", "LT", "Activ"]
        }
      ]
    },
    Trailblazer: {
      name: "Trailblazer",
      description: "Chevrolet Trailblazer es un SUV subcompacto de Chevrolet, lanzado en 2021",
      generations: [
        {
          name: "Trailblazer (2021-Present)",
          years: { start: 2021, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["GM E2"],
          engines: [
            {
              displacement: "1.2",
              fuel_type: "Turbo Petrol",
              power_range: [137],
              torque: [184],
              transmission: ["6AT"],
              drive_type: ["fwd"],
              emissions: [135],
              consumption: { urban: [8.5], extra_urban: [5.5], combined: [7.0] },
              eco_label: ["D"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["LS", "1LT", "2LT", "RS", "Activ", "Premier"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/chevrolet.js', 'export default ' + JSON.stringify(chevroletData, null, 2) + ';');
console.log('Chevrolet updated with 5 models');
