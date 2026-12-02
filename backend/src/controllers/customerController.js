import * as Customer from '../models/customerModel.js';
import { asyncHandler } from '../utils/asyncHandler.js';
import { sendError } from '../utils/http.js';
import * as CustomerView from '../views/customerView.js';

export const dashboard=asyncHandler(async(req,res)=>{
  const data=await Customer.getDashboard(req.user.id);
  if(!data)return sendError(res,404,'Borrower profile not found.');
  res.json(CustomerView.dashboard(data));
});
export const apply=asyncHandler(async(req,res)=>{
  const {productId,amount,termMonths}=req.body || {};
  if(!Number.isInteger(Number(productId))||!Number.isFinite(Number(amount))||Number(amount)<=0||!Number.isInteger(Number(termMonths))||Number(termMonths)<1)
    return sendError(res,400,'Enter a valid loan product, a positive whole-number amount, and a whole-number term of at least one month.');
  const result=await Customer.createLoanApplication(req.user.id,req.body);
  if(result.noProfile)return sendError(res,404,'Borrower profile not found.');
  if(result.noProduct)return sendError(res,404,'Loan product unavailable.');
  if(result.kycRequired)return sendError(res,403,'Your identity verification must be completed before applying.');
  if(result.ineligible)return sendError(res,400,'Requested amount, term, or income does not meet this product’s criteria.');
  res.status(201).json(CustomerView.applicationSubmitted(result));
});
export const payments=asyncHandler(async(req,res)=>res.json(CustomerView.payments(await Customer.listLoanPayments(req.user.id,req.params.id))));
export const creditScore=asyncHandler(async(req,res)=>{
  const result=await Customer.calculateCreditScore(req.user.id);
  if(!result)return sendError(res,404,'Borrower profile not found.');
  res.json(CustomerView.creditScore(result));
});
