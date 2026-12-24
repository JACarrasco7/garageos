const fs = require('fs');

// Update Chevrolet with realistic American car data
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
    }
  }
};

fs.writeFileSync('database/json/chevrolet.js', 'export default ' + JSON.stringify(chevroletData, null, 2) + ';');
console.log('Chevrolet file updated with realistic American car data');
