export const user = record => ({id:record.user_id,name:record.full_name,email:record.email,role:record.role_name,active:!!record.is_active});
export const customerRegistration = record => ({message:'Borrower account created.',user:record});
export const companyRegistration = record => ({message:'Company submitted for admin review.',company:record});
export const session = (record,token,company) => ({token,user:user(record),company:company&&{id:company.company_id,name:company.company_name,approvalStatus:company.approval_status}});
export const currentAccount = (record,company) => ({user:user(record),company:company&&{id:company.company_id,name:company.company_name,approvalStatus:company.approval_status}});
