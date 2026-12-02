import bcrypt from 'bcryptjs';
import { query, withTransaction } from '../config/database.js';

export async function createCustomerAccount(data) {
  return withTransaction(async run => {
    const [user] = await run('INSERT INTO users (role_id,full_name,email,phone_number,password_hash) VALUES (5,?,?,?,?) RETURNING user_id', [data.fullName.trim(), data.email.toLowerCase().trim(), data.phone.trim(), await bcrypt.hash(data.password, 12)]);
    await run('INSERT INTO customers (user_id,national_id_number,full_name,phone_number,email,physical_address,monthly_income_rwf) VALUES (?,?,?,?,?,?,?)', [user.user_id, data.nationalId, data.fullName.trim(), data.phone.trim(), data.email.toLowerCase().trim(), data.address.trim(), Number(data.monthlyIncome) || 0]);
    return { id: user.user_id, name: data.fullName, email: data.email, role: 'CUSTOMER' };
  });
}

export async function createCompanyAccount(data) {
  return withTransaction(async run => {
    const [user] = await run('INSERT INTO users (role_id,full_name,email,phone_number,password_hash) VALUES (6,?,?,?,?) RETURNING user_id', [data.fullName.trim(), data.email.toLowerCase().trim(), data.phone.trim(), await bcrypt.hash(data.password, 12)]);
    const [company] = await run("INSERT INTO companies (company_name,registration_number,contact_email,contact_phone,physical_address,website,description,owner_user_id,approval_status) VALUES (?,?,?,?,?,?,?,?,'PENDING') RETURNING company_id", [data.companyName.trim(), data.registrationNumber.trim(), data.email.toLowerCase().trim(), data.phone.trim(), data.address.trim(), data.website || null, data.description || null, user.user_id]);
    return { id: company.company_id, name: data.companyName, approvalStatus: 'PENDING' };
  });
}

export async function findUserByEmail(email) {
  const [user] = await query('SELECT u.*,r.role_name FROM users u JOIN roles r ON r.role_id=u.role_id WHERE u.email=? LIMIT 1', [String(email || '').toLowerCase().trim()]);
  return user;
}

export async function verifyPassword(user, password) {
  return !!user && !!user.is_active && bcrypt.compare(password || '', user.password_hash);
}

export async function companyForOwner(userId) {
  const [company] = await query('SELECT company_id,company_name,approval_status FROM companies WHERE owner_user_id=?', [userId]);
  return company;
}

export async function findActiveUserById(userId) {
  const [user] = await query('SELECT u.*,r.role_name FROM users u JOIN roles r ON r.role_id=u.role_id WHERE user_id=?', [userId]);
  return user;
}

export async function markLogin(userId) {
  await query('UPDATE users SET last_login_at=NOW() WHERE user_id=?', [userId]);
}
