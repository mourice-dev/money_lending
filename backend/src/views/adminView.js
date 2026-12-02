export const overview = data => ({users:data.users,companies:data.companies,pendingCompanies:data.pendingCompanies,applications:data.applications});
export const users = records => records;
export const companies = records => records;
export const message = text => ({message:text});
