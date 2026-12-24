const fs = require('fs');

// Update Seat with realistic Spanish car data
const seatData = {
  Seat: {
    Leon: {
      name: "Leon",
      description: "Seat Leon es un coche familiar compacto de Seat, lanzado en 1990",
      generations: [
        {
          name: "Leon (MQB)",
          years: { start: 2012, end: 2020 },
          type_codes: ["A1", "A2"],
          platforms: ["MQB A0"],
          engines: [
            {
              displacement: "1.4",
              fuel_type: "TSI",
              power_range: [120, 180],
              torque: [200, 250],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd", "4x4"],
              emissions: [130, 165],
              consumption: { urban: [6.5], extra_urban: [4.8], combined: [5.5] },
              eco_label: ["C", "D"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Style", "Sport", "FR", "ST", "Leon Cupra"]
        }
      ]
    },
    Ibiza: {
      name: "Ibiza",
      description: "Seat Ibiza es un coche compacto de Seat, lanzado en 1974",
      generations: [
        {
          name: "Ibiza (FR)",
          years: { start: 2017, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["MQB A0"],
          engines: [
            {
              displacement: "1.0",
              fuel_type: "TSI",
              power_range: [95, 150],
              torque: [150, 200],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [105, 145],
              consumption: { urban: [5.8], extra_urban: [4.2], combined: [5.0] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Style", "Sport", "FR", "Cupra"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/seat.js', 'export default ' + JSON.stringify(seatData, null, 2) + ';');
console.log('Seat file updated with realistic Spanish car data');
