import * as Admin from '../models/adminModel.js';
import { asyncHandler } from '../utils/asyncHandler.js';
import { sendError } from '../utils/http.js';
import * as AdminView from '../views/adminView.js';

export const overview=asyncHandler(async(req,res)=>res.json(AdminView.overview(await Admin.getOverview())));
export const users=asyncHandler(async(req,res)=>res.json(AdminView.users(await Admin.listUsers())));
export const companies=asyncHandler(async(req,res)=>res.json(AdminView.companies(await Admin.listCompanies())));
export const kyc=asyncHandler(async(req,res)=>{
  const {status}=req.body;
  if(!['PENDING','VERIFIED','REJECTED'].includes(status))return sendError(res,400,'KYC status must be PENDING, VERIFIED, or REJECTED.');
  if(!await Admin.setKycStatus(req.params.id,status))return sendError(res,404,'Customer not found.');
  res.json(AdminView.message(`Customer identity ${status.toLowerCase()}.`));
});
export const userStatus=asyncHandler(async(req,res)=>{
  if(Number(req.params.id)===req.user.id)return sendError(res,400,'You cannot deactivate your own account.');
  if(typeof req.body.active!=='boolean')return sendError(res,400,'active must be true or false.');
  if(!await Admin.setUserActive(req.params.id,req.body.active))return sendError(res,404,'User not found.');
  res.json(AdminView.message(`User ${req.body.active?'activated':'deactivated'}.`));
});
export const deleteUser=asyncHandler(async(req,res)=>{
  if(Number(req.params.id)===req.user.id)return sendError(res,400,'You cannot delete your own account.');
  const result=await Admin.removeUser(req.params.id);
  if(result.conflict)return sendError(res,409,result.conflict);
  if(!result.deleted)return sendError(res,404,'User not found.');
  res.status(204).end();
});
export const companyStatus=asyncHandler(async(req,res)=>{
  const {approvalStatus,active}=req.body;
  if(approvalStatus&&!['APPROVED','REJECTED','PENDING'].includes(approvalStatus))return sendError(res,400,'Invalid approval status.');
  if(!approvalStatus&&typeof active!=='boolean')return sendError(res,400,'Provide an approvalStatus or boolean active value.');
  const result=await Admin.updateCompany(req.params.id,req.user.id,{approvalStatus,active});
  if(!result.found)return sendError(res,404,'Company not found.');
  res.json(AdminView.message('Company updated.'));
});
export const deleteCompany=asyncHandler(async(req,res)=>{
  const result=await Admin.removeCompany(req.params.id);
  if(result.conflict)return sendError(res,409,result.conflict);
  if(!result.deleted)return sendError(res,404,'Company not found.');
  res.status(204).end();
});
