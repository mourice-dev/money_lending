import readline from 'node:readline/promises';
import { stdin as input, stdout as output } from 'node:process';
import bcrypt from 'bcryptjs';
import { pool } from './config/database.js';

const rl = readline.createInterface({ input, output });
try {
  const fullName = (await rl.question('Admin full name: ')).trim();
  const email = (await rl.question('Admin email: ')).trim().toLowerCase();
  const password = await rl.question('Admin password (minimum 12 characters): ');
  if (!fullName || !/^\S+@\S+\.\S+$/.test(email) || password.length < 12) throw new Error('Enter a name, valid email, and password of at least 12 characters.');
  const hash = await bcrypt.hash(password, 12);
  await pool.query('INSERT INTO users (role_id,full_name,email,password_hash) VALUES (1,$1,$2,$3)', [fullName,email,hash]);
  console.log(`Admin account created for ${email}.`);
} catch (error) {
  console.error(error.code === '23505' ? 'That email already has an account.' : error.message);
  process.exitCode = 1;
} finally {
  rl.close();
  await pool.end();
}
