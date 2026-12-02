import { sendError } from '../utils/http.js';

export function notFound(req, res) {
  return sendError(res, 404, 'API endpoint not found.');
}

export function errorHandler(error, req, res, next) {
  console.error(error);
  return sendError(res, 500, 'Request could not be completed.');
}
