import * as Company from '../models/companyModel.js';
import { asyncHandler } from '../utils/asyncHandler.js';
import { sendError } from '../utils/http.js';
import * as CompanyView from '../views/companyView.js';

export const dashboard=asyncHandler(async(req,res)=>res.json(CompanyView.dashboard(await Company.getCompanyDashboard(req.company.company_id,req.company.company_name))));
export const products=asyncHandler(async(req,res)=>res.json(CompanyView.products(await Company.listCompanyProducts(req.company.company_id))));
const productInputError = body => {
  const b=body || {};
  const min=Number(b.minAmount),max=Number(b.maxAmount),rate=Number(b.interestRate),penalty=Number(b.penaltyRate ?? 0);
  const defaultTerm=Number(b.defaultTerm),maxTerm=Number(b.maxTerm);
  if(typeof b.productName!=='string'||!b.productName.trim()||b.productName.trim().length>80
    ||!Number.isFinite(min)||min<=0||!Number.isFinite(max)||max<min
    ||!Number.isFinite(rate)||rate<0||!Number.isFinite(penalty)||penalty<0
    ||!Number.isInteger(defaultTerm)||defaultTerm<1||!Number.isInteger(maxTerm)||maxTerm<defaultTerm
    ||(b.description!=null&&typeof b.description!=='string')
    ||(b.requiresCollateral!=null&&typeof b.requiresCollateral!=='boolean')
    ||(b.isActive!=null&&typeof b.isActive!=='boolean')) return 'Check product name, positive amount range, nonnegative interest rates, loan terms, and boolean options.';
  return null;
};
export const createProduct=asyncHandler(async(req,res)=>{
  const b=req.body;
  const invalid=productInputError(b);
  if(invalid)return sendError(res,400,invalid);
  const id=await Company.createProduct(req.company.company_id,b);
  res.status(201).json(CompanyView.productCreated(id));
});
export const product=asyncHandler(async(req,res)=>{
  const id=Number(req.params.id);
  if(!Number.isInteger(id)||id<1)return sendError(res,400,'Product ID must be a positive integer.');
  const record=await Company.getCompanyProduct(req.company.company_id,id);
  if(!record)return sendError(res,404,'Product not found.');
  res.json(CompanyView.product(record));
});
export const updateProduct=asyncHandler(async(req,res)=>{
  const id=Number(req.params.id);
  if(!Number.isInteger(id)||id<1)return sendError(res,400,'Product ID must be a positive integer.');
  const invalid=productInputError(req.body);
  if(invalid)return sendError(res,400,invalid);
  const updated=await Company.updateProduct(req.company.company_id,id,req.body);
  if(!updated)return sendError(res,404,'Product not found.');
  res.json(CompanyView.productUpdated(updated));
});
export const deleteProduct=asyncHandler(async(req,res)=>{
  const id=Number(req.params.id);
  if(!Number.isInteger(id)||id<1)return sendError(res,400,'Product ID must be a positive integer.');
  const deactivated=await Company.deactivateProduct(req.company.company_id,id);
  if(!deactivated)return sendError(res,404,'Product not found.');
  res.json(CompanyView.productDeactivated(deactivated));
});
export const applications=asyncHandler(async(req,res)=>res.json(CompanyView.applications(await Company.listApplications(req.company.company_id))));
export const reviewApplication=asyncHandler(async(req,res)=>{
  const {status,notes,approvedAmount}=req.body;
  if(!['UNDER_REVIEW','APPROVED','REJECTED'].includes(status))return sendError(res,400,'Choose UNDER_REVIEW, APPROVED, or REJECTED.');
  const result=await Company.reviewApplication(req.company.company_id,req.user.id,req.params.id,status,approvedAmount,notes);
  if(result.notFound)return sendError(res,404,'Application not found.');
  if(result.conflict)return sendError(res,409,'This application already has a final decision.');
  if(result.invalidAmount)return sendError(res,400,'Approved amount must be positive and no greater than requested.');
  res.json(CompanyView.applicationReviewed(status));
});
export const loans=asyncHandler(async(req,res)=>res.json(CompanyView.loans(await Company.listCompanyLoans(req.company.company_id))));
export const disburse=asyncHandler(async(req,res)=>{
  const {paymentMethod,reference}=req.body;
  if(!['CASH','BANK_TRANSFER','MOBILE_MONEY'].includes(paymentMethod)||!reference)return sendError(res,400,'Provide valid payment method and transaction reference.');
  const result=await Company.recordDisbursement(req.company.company_id,req.user.id,req.params.id,req.body);
  if(result.notFound)return sendError(res,404,'Loan not found.');
  if(result.invalidState)return sendError(res,409,'Only approved loans can be disbursed.');
  if(result.invalidAmount)return sendError(res,400,'Disbursement amount must match approved principal.');
  res.status(201).json(CompanyView.disbursed());
});
export const repayment=asyncHandler(async(req,res)=>{
  if(!(Number(req.body.amount)>0)||!['CASH','BANK_TRANSFER','MOBILE_MONEY'].includes(req.body.paymentMethod))return sendError(res,400,'Enter a positive amount and valid payment method.');
  const result=await Company.recordRepayment(req.company.company_id,req.user.id,req.params.id,req.body);
  if(result.notFound)return sendError(res,404,'Loan not found.');
  if(result.invalidState)return sendError(res,400,'Payment exceeds balance or loan is not active.');
  res.status(201).json(CompanyView.repayment(result));
});
