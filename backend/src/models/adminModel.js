import { query, withTransaction } from '../config/database.js';

export async function getOverview() {
  const [users] = await query('SELECT COUNT(*)::int total FROM users');
  const [companies] = await query("SELECT COUNT(*)::int total, COUNT(*) FILTER (WHERE approval_status='PENDING')::int pending FROM companies");
  const [applications] = await query('SELECT COUNT(*)::int total FROM loan_applications');
  return { users: users.total, companies: companies.total, pendingCompanies: companies.pending || 0, applications: applications.total };
}

export const listUsers = () => query('SELECT u.user_id id,u.full_name name,u.email,u.phone_number phone,u.is_active active,r.role_name role,u.created_at "createdAt",c.customer_id "customerId",c.kyc_status "kycStatus" FROM users u JOIN roles r ON r.role_id=u.role_id LEFT JOIN customers c ON c.user_id=u.user_id ORDER BY u.created_at DESC');
export const listCompanies = () => query('SELECT c.company_id id,c.company_name name,c.registration_number "registrationNumber",c.contact_email email,c.contact_phone phone,c.physical_address address,c.approval_status "approvalStatus",u.is_active "ownerActive",c.created_at "createdAt",u.full_name "ownerName",u.email "ownerEmail" FROM companies c JOIN users u ON u.user_id=c.owner_user_id ORDER BY c.created_at DESC');

export async function setKycStatus(customerId, status) {
  const result = await query('UPDATE customers SET kyc_status=? WHERE customer_id=?', [status, customerId]);
  return result.affectedRows;
}

export async function setUserActive(userId, active) {
  const result = await query('UPDATE users SET is_active=? WHERE user_id=?', [active, userId]);
  return result.affectedRows;
}

export async function removeUser(userId) {
  const [owned] = await query('SELECT c.company_id FROM companies c JOIN loan_products p ON p.company_id=c.company_id JOIN loan_applications a ON a.product_id=p.product_id JOIN loans l ON l.application_id=a.application_id WHERE c.owner_user_id=? LIMIT 1', [userId]);
  if (owned) return { conflict: 'This account owns a company with loan history. Deactivate it to preserve financial records.' };
  const [borrowerLoan] = await query('SELECT l.loan_id FROM loans l JOIN customers c ON c.customer_id=l.customer_id WHERE c.user_id=? LIMIT 1', [userId]);
  if (borrowerLoan) return { conflict: 'This borrower has loan history. Deactivate the account to preserve financial records.' };
  const result = await query('DELETE FROM users WHERE user_id=?', [userId]);
  return { deleted: result.affectedRows };
}

export async function updateCompany(companyId, reviewerId, { approvalStatus, active }) {
  return withTransaction(async run => {
    if (approvalStatus) {
      const result = await run('UPDATE companies SET approval_status=?,reviewed_by=?,reviewed_at=NOW() WHERE company_id=?', [approvalStatus, reviewerId, companyId]);
      if (!result.affectedRows) return { found: false };
    }
    if (typeof active === 'boolean') {
      const result = await run('UPDATE users u SET is_active=? FROM companies c WHERE c.owner_user_id=u.user_id AND c.company_id=?', [active, companyId]);
      if (!result.affectedRows) return { found: false };
    }
    return { found: true };
  });
}

export async function removeCompany(companyId) {
  const [loan] = await query('SELECT l.loan_id FROM loans l JOIN loan_applications a ON a.application_id=l.application_id WHERE a.company_id=? LIMIT 1', [companyId]);
  if (loan) return { conflict: 'This company has loan history. Deactivate it to preserve financial records.' };
  const result = await query('DELETE FROM companies WHERE company_id=?', [companyId]);
  return { deleted: result.affectedRows };
}
