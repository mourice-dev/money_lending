import { query, withTransaction } from '../config/database.js';

export async function getCompanyDashboard(companyId, name) {
  const [products] = await query('SELECT COUNT(*)::int total FROM loan_products WHERE company_id=?', [companyId]);
  const [applications] = await query("SELECT COUNT(*)::int total, COUNT(*) FILTER (WHERE status='SUBMITTED')::int pending FROM loan_applications WHERE company_id=?", [companyId]);
  const [loans] = await query('SELECT COUNT(*)::int total,COALESCE(SUM(outstanding_balance_rwf),0) outstanding FROM loans l JOIN loan_applications a ON a.application_id=l.application_id WHERE a.company_id=?', [companyId]);
  return { company: name, products: products.total, applications: applications.total, pendingApplications: applications.pending || 0, loans: loans.total, outstanding: loans.outstanding || 0 };
}

export const listCompanyProducts = companyId => query('SELECT * FROM loan_products WHERE company_id=? ORDER BY product_id DESC', [companyId]);
export const getCompanyProduct = (companyId, productId) => query('SELECT * FROM loan_products WHERE company_id=? AND product_id=?', [companyId,productId]).then(rows=>rows[0] || null);
export async function createProduct(companyId, data) {
  const [product] = await query('INSERT INTO loan_products (company_id,product_name,description,min_amount_rwf,max_amount_rwf,interest_rate_pct,penalty_rate_pct,default_term_months,max_term_months,requires_collateral,is_active) VALUES (?,?,?,?,?,?,?,?,?,?,TRUE) RETURNING product_id', [companyId,data.productName.trim(),data.description || null,Number(data.minAmount),Number(data.maxAmount),Number(data.interestRate),Number(data.penaltyRate)||0,Number(data.defaultTerm),Number(data.maxTerm),!!data.requiresCollateral]);
  return product.product_id;
}

export async function updateProduct(companyId, productId, data) {
  const [product] = await query('UPDATE loan_products SET product_name=?,description=?,min_amount_rwf=?,max_amount_rwf=?,interest_rate_pct=?,penalty_rate_pct=?,default_term_months=?,max_term_months=?,requires_collateral=?,is_active=? WHERE company_id=? AND product_id=? RETURNING product_id', [data.productName.trim(),data.description || null,Number(data.minAmount),Number(data.maxAmount),Number(data.interestRate),Number(data.penaltyRate)||0,Number(data.defaultTerm),Number(data.maxTerm),!!data.requiresCollateral,data.isActive !== false,companyId,productId]);
  return product?.product_id || null;
}

export async function deactivateProduct(companyId, productId) {
  const [product] = await query('UPDATE loan_products SET is_active=FALSE WHERE company_id=? AND product_id=? RETURNING product_id', [companyId,productId]);
  return product?.product_id || null;
}

export const listApplications = companyId => query('SELECT a.*,c.full_name customer_name,c.phone_number customer_phone,c.monthly_income_rwf,lp.product_name FROM loan_applications a JOIN customers c ON c.customer_id=a.customer_id JOIN loan_products lp ON lp.product_id=a.product_id WHERE a.company_id=? ORDER BY a.submission_date DESC', [companyId]);

export async function reviewApplication(companyId, reviewerId, applicationId, status, approvedAmount, notes) {
  return withTransaction(async run => {
    const [application] = await run('SELECT a.*,lp.interest_rate_pct FROM loan_applications a JOIN loan_products lp ON lp.product_id=a.product_id WHERE a.application_id=? AND a.company_id=? FOR UPDATE', [applicationId,companyId]);
    if (!application) return { notFound: true };
    if (['APPROVED','REJECTED'].includes(status) && !['SUBMITTED','UNDER_REVIEW'].includes(application.status)) return { conflict: true };
    const amount = Number(approvedAmount || application.amount_requested_rwf);
    if (status === 'APPROVED' && (amount < 1 || amount > Number(application.amount_requested_rwf))) return { invalidAmount: true };
    await run("UPDATE loan_applications SET status=?,reviewed_by=?,decision_date=CASE WHEN ? IN ('APPROVED','REJECTED') THEN NOW() ELSE NULL END,approved_amount_rwf=CASE WHEN ?='APPROVED' THEN ?::numeric ELSE NULL END,manager_notes=? WHERE application_id=?", [status,reviewerId,status,status,amount,notes || null,application.application_id]);
    if (status === 'APPROVED') {
      const interest = amount * Number(application.interest_rate_pct) / 100;
      await run("INSERT INTO loans (application_id,customer_id,principal_amount_rwf,interest_rate_pct,interest_amount_rwf,total_payable_rwf,outstanding_balance_rwf,term_months,status) VALUES (?,?,?,?,?,?,?,?, 'APPROVED')", [application.application_id,application.customer_id,amount,application.interest_rate_pct,interest,amount+interest,amount+interest,application.term_months]);
    }
    return { success: true };
  });
}

export const listCompanyLoans = companyId => query('SELECT l.*,c.full_name customer_name,a.application_id FROM loans l JOIN loan_applications a ON a.application_id=l.application_id JOIN customers c ON c.customer_id=l.customer_id WHERE a.company_id=? ORDER BY l.loan_id DESC', [companyId]);

export async function recordDisbursement(companyId, actorId, loanId, { amount, paymentMethod, reference, date }) {
  return withTransaction(async run => {
    const [loan] = await run('SELECT l.* FROM loans l JOIN loan_applications a ON a.application_id=l.application_id WHERE l.loan_id=? AND a.company_id=? FOR UPDATE', [loanId,companyId]);
    if (!loan) return { notFound: true };
    if (loan.status !== 'APPROVED') return { invalidState: true };
    const disbursed = Number(amount || loan.principal_amount_rwf);
    if (disbursed !== Number(loan.principal_amount_rwf)) return { invalidAmount: true };
    const disbursementDate = date || new Date().toISOString().slice(0,10);
    await run('INSERT INTO disbursements (loan_id,amount_rwf,disbursement_date,payment_method,external_reference,disbursed_by) VALUES (?,?,?,?,?,?)', [loan.loan_id,disbursed,disbursementDate,paymentMethod,reference,actorId]);
    await run("UPDATE loans SET status='ACTIVE',disbursement_date=?,maturity_date=(?::date + term_months * INTERVAL '1 month')::date WHERE loan_id=?", [disbursementDate,disbursementDate,loan.loan_id]);
    return { success: true };
  });
}

export async function recordRepayment(companyId, actorId, loanId, { amount, paymentMethod, reference, date }) {
  return withTransaction(async run => {
    const [loan] = await run('SELECT l.* FROM loans l JOIN loan_applications a ON a.application_id=l.application_id WHERE l.loan_id=? AND a.company_id=? FOR UPDATE', [loanId,companyId]);
    if (!loan) return { notFound: true };
    const value = Number(amount);
    if (!['ACTIVE','OVERDUE'].includes(loan.status) || value > Number(loan.outstanding_balance_rwf)) return { invalidState: true };
    const balance = Number((Number(loan.outstanding_balance_rwf)-value).toFixed(2));
    const receipt = `RCPT-${Date.now()}-${loan.loan_id}`;
    await run('INSERT INTO payments (receipt_number,loan_id,amount_paid_rwf,payment_date,payment_method,reference_code,balance_after_rwf,received_by_user_id) VALUES (?,?,?,?,?,?,?,?)', [receipt,loan.loan_id,value,date || new Date().toISOString().slice(0,10),paymentMethod,reference || null,balance,actorId]);
    await run('UPDATE loans SET outstanding_balance_rwf=?,status=? WHERE loan_id=?', [balance,balance===0?'COMPLETED':'ACTIVE',loan.loan_id]);
    return { receiptNumber: receipt, balanceAfter: balance };
  });
}
