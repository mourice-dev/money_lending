import jwt from 'jsonwebtoken';
import { sendError } from '../utils/http.js';

export function authenticate(req, res, next) {
  try {
    const token = req.headers.authorization?.replace(/^Bearer\s+/i, '');
    if (!token) return sendError(res, 401, 'Sign in is required.');
    req.user = jwt.verify(token, process.env.JWT_SECRET || 'dev-only-change-me');
    next();
  } catch {
    return sendError(res, 401, 'Invalid or expired session.');
  }
}

export const authorize = (...roles) => (req, res, next) =>
  roles.includes(req.user?.role) ? next() : sendError(res, 403, 'You are not allowed to do this.');
