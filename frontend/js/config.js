/**
 * config.js
 * Configuración global del frontend.
 * Cambia API_BASE_URL si el backend corre en otro puerto o host.
 */
const API_BASE_URL = 'http://localhost:8000';

// Instancia de Axios preconfigurada
const api = axios.create({
    baseURL: API_BASE_URL,
    headers: { 'Content-Type': 'application/json' },
});
