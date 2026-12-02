import fs from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { pool } from './config/database.js';
const sqlPath = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../sql/schema.sql');
await pool.query(await fs.readFile(sqlPath, 'utf8'));
console.log('Neon PostgreSQL schema is ready.');
await pool.end();
