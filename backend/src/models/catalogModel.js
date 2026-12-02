import { query } from '../config/database.js';

export const listApprovedCompanies = () => query("SELECT company_id id,company_name name,description,physical_address address,contact_phone phone FROM companies WHERE approval_status='APPROVED' ORDER BY company_name");

export function listApprovedProducts(companyId) {
  return companyId
    ? query("SELECT lp.*,c.company_name FROM loan_products lp JOIN companies c ON c.company_id=lp.company_id WHERE lp.company_id=? AND lp.is_active=TRUE AND c.approval_status='APPROVED'", [companyId])
    : query("SELECT lp.*,c.company_name FROM loan_products lp JOIN companies c ON c.company_id=lp.company_id WHERE lp.is_active=TRUE AND c.approval_status='APPROVED'");
}
