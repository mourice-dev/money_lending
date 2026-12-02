import { companyForOwner } from '../models/authModel.js';
import { sendError } from '../utils/http.js';

export async function requireApprovedCompany(req,res,next){
  try{
    const company=await companyForOwner(req.user.id);
    if(!company)return sendError(res,404,'Company profile not found.');
    if(company.approval_status!=='APPROVED')return sendError(res,403,'Company access is waiting for admin approval.');
    req.company=company;
    next();
  }catch(error){next(error)}
}
