import { query } from '../config/database.js';

export async function getDashboard(userId) {
  const [customer] = await query('SELECT * FROM customers WHERE user_id=?', [userId]);
  if (!customer) return null;
  const companies = await query("SELECT company_id id,company_name name,description,physical_address address FROM companies WHERE approval_status='APPROVED' ORDER BY company_name");
  const applications = await query('SELECT a.*,lp.product_name,co.company_name FROM loan_applications a JOIN loan_products lp ON lp.product_id=a.product_id JOIN companies co ON co.company_id=lp.company_id WHERE a.customer_id=? ORDER BY a.submission_date DESC', [customer.customer_id]);
  const loans = await query('SELECT l.*,co.company_name FROM loans l JOIN loan_applications a ON a.application_id=l.application_id JOIN loan_products lp ON lp.product_id=a.product_id JOIN companies co ON co.company_id=lp.company_id WHERE l.customer_id=? ORDER BY l.loan_id DESC', [customer.customer_id]);
  const payments = await query('SELECT p.* FROM payments p JOIN loans l ON l.loan_id=p.loan_id WHERE l.customer_id=? ORDER BY p.payment_date DESC,p.payment_id DESC LIMIT 8', [customer.customer_id]);
  return { profile: customer, companies, applications, loans, payments };
}

export async function createLoanApplication(userId, { productId, amount, termMonths, purpose }) {
  const [customer] = await query('SELECT * FROM customers WHERE user_id=?', [userId]);
  if (!customer) return { noProfile: true };
  const [product] = await query("SELECT lp.* FROM loan_products lp JOIN companies c ON c.company_id=lp.company_id WHERE lp.product_id=? AND lp.is_active=TRUE AND c.approval_status='APPROVED'", [productId]);
  if (!product) return { noProduct: true };
  if (customer.kyc_status !== 'VERIFIED') return { kycRequired: true };
  if (Number(amount)<Number(product.min_amount_rwf)||Number(amount)>Number(product.max_amount_rwf)||Number(termMonths)<1||Number(termMonths)>Number(product.max_term_months)||Number(customer.monthly_income_rwf)<Number(product.minimum_monthly_income_rwf)) return { ineligible: true };
  const [application] = await query("INSERT INTO loan_applications (customer_id,company_id,product_id,amount_requested_rwf,term_months,purpose,submitted_by,status) VALUES (?,?,?,?,?,?,?,'SUBMITTED') RETURNING application_id", [customer.customer_id,product.company_id,productId,Number(amount),Number(termMonths),purpose || null,userId]);
  return { id: application.application_id, status: 'SUBMITTED' };
}

export const listLoanPayments = (userId, loanId) => query('SELECT p.* FROM payments p JOIN loans l ON l.loan_id=p.loan_id JOIN customers c ON c.customer_id=l.customer_id WHERE p.loan_id=? AND c.user_id=? ORDER BY p.payment_date DESC', [loanId,userId]);

export async function calculateCreditScore(userId) {
  const [customer] = await query('SELECT * FROM customers WHERE user_id=?', [userId]);
  if (!customer) return null;
  const [history] = await query(`SELECT COUNT(DISTINCT l.loan_id) loan_count,
    COALESCE(SUM(CASE WHEN l.status='COMPLETED' THEN 1 ELSE 0 END),0) completed_loans,
    COALESCE(SUM(CASE WHEN l.status IN ('OVERDUE','DEFAULTED','WRITTEN_OFF') THEN 1 ELSE 0 END),0) adverse_loans,
    COALESCE(SUM(CASE WHEN l.status IN ('ACTIVE','DISBURSED','OVERDUE') THEN l.outstanding_balance_rwf ELSE 0 END),0) outstanding
    FROM loans l WHERE l.customer_id=?`, [customer.customer_id]);
  let score=300;
  if(customer.kyc_status==='VERIFIED') score+=100;
  score+=Math.min(180,Number(customer.monthly_income_rwf)>0?Math.floor(Number(customer.monthly_income_rwf)/100000)*10:0);
  score+=Math.min(200,Number(history.completed_loans)*50);
  score-=Math.min(220,Number(history.adverse_loans)*110);
  if(Number(customer.monthly_income_rwf)>0) score-=Math.min(100,Math.floor(Number(history.outstanding)/Number(customer.monthly_income_rwf))*15);
  score=Math.max(300,Math.min(850,score));
  return { score, band: score>=700?'STRONG':score>=580?'FAIR':'BUILDING', factors:{identity:customer.kyc_status,completedLoans:history.completed_loans,adverseLoans:history.adverse_loans,monthlyIncome:customer.monthly_income_rwf,outstandingBalance:history.outstanding}, notice:'Indicative educational score only; lending decisions remain with each company.' };
}
