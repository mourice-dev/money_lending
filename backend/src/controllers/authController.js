import jwt from 'jsonwebtoken';
import { createCompanyAccount, createCustomerAccount, companyForOwner, findActiveUserById, findUserByEmail, markLogin, verifyPassword } from '../models/authModel.js';
import { asyncHandler } from '../utils/asyncHandler.js';
import { sendError } from '../utils/http.js';
import * as AuthView from '../views/authView.js';

const tokenFor = user => jwt.sign({id:user.user_id,role:user.role_name},process.env.JWT_SECRET || 'dev-only-change-me',{expiresIn:'8h'});

export const registerCustomer = asyncHandler(async (req,res) => {
  const {fullName,email,phone,password,nationalId,address,monthlyIncome}=req.body;
  if(!fullName||!email||!password||!nationalId||!address||!phone||!/^\d{16}$/.test(nationalId)||password.length<8||Number(monthlyIncome)<0)
    return sendError(res,400,'Provide all required details, a 16 digit national ID, and a password of at least 8 characters.');
  try{const user=await createCustomerAccount(req.body);res.status(201).json(AuthView.customerRegistration(user))}
  catch(error){if(error.code==='23505')return sendError(res,409,'Email or national ID is already registered.');throw error}
});

export const registerCompany = asyncHandler(async (req,res) => {
  const {fullName,email,phone,password,companyName,registrationNumber,address}=req.body;
  if(!fullName||!email||!phone||!password||!companyName||!registrationNumber||!address||password.length<8)
    return sendError(res,400,'Complete all required company and owner fields; password must be at least 8 characters.');
  try{const company=await createCompanyAccount(req.body);res.status(201).json(AuthView.companyRegistration(company))}
  catch(error){if(error.code==='23505')return sendError(res,409,'Email or company registration is already in use.');throw error}
});

export const login = asyncHandler(async (req,res) => {
  const {email,password}=req.body;
  const user=await findUserByEmail(email);
  if(!await verifyPassword(user,password))return sendError(res,401,'Email or password is incorrect, or this account is inactive.');
  let company=null;
  if(user.role_name==='COMPANY'){
    company=await companyForOwner(user.user_id);
    if(!company||company.approval_status==='REJECTED')return sendError(res,403,'This company registration was declined. Contact an administrator.');
  }
  try { await markLogin(user.user_id); }
  catch (error) { console.warn('Could not update last login timestamp.', error.code || error.message); }
  res.json(AuthView.session(user,tokenFor(user),company));
});

export const me = asyncHandler(async (req,res) => {
  const user=await findActiveUserById(req.user.id);
  if(!user||!user.is_active)return sendError(res,401,'Account unavailable.');
  const company=user.role_name==='COMPANY'?await companyForOwner(user.user_id):null;
  res.json(AuthView.currentAccount(user,company));
});
