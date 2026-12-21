import http from "k6/http";
import { check, sleep } from "k6";

/**
 * Prueba de carga básica para validar concurrencia (PHP-FPM + Nginx + API agentes/Moodle).
 * Uso:
 *   k6 run -e BASE_URL=http://localhost:8001 -e JWT_TOKEN=<token> docs/k6/chat-agentes-load.js
 */
export const options = {
  stages: [
    { duration: "20s", target: 10 },
    { duration: "40s", target: 30 },
    { duration: "20s", target: 0 },
  ],
  thresholds: {
    http_req_failed: ["rate<0.01"],
    http_req_duration: ["p(95)<1500"],
  },
};

const BASE_URL = __ENV.BASE_URL || "http://localhost:8001";
const JWT_TOKEN = __ENV.JWT_TOKEN || "";

export default function () {
  const headers = {
    Authorization: `Bearer ${JWT_TOKEN}`,
    Accept: "application/json",
  };

  const resTools = http.get(`${BASE_URL}/api/herramientas`, { headers });
  check(resTools, { "herramientas 200": (r) => r.status === 200 });

  const resConsumo = http.get(`${BASE_URL}/api/consumo/mio`, { headers });
  check(resConsumo, { "consumo 200": (r) => r.status === 200 });

  const resApprovals = http.get(`${BASE_URL}/api/aprobaciones`, { headers });
  check(resApprovals, { "aprobaciones 200": (r) => r.status === 200 });

  sleep(1);
}
