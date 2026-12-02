import { randomBytes } from 'node:crypto';
import bcrypt from 'bcryptjs';
import { pool,withTransaction } from './config/database.js';

const createdCredentials=[];
const password=()=>`${randomBytes(15).toString('base64url')}!a3`;
const accountData=[
  {roleId:1,role:'SUPER_ADMIN',name:'Demo Platform Admin',email:'admin@imena.test',phone:'0780000000'},
  {roleId:6,role:'COMPANY',name:'Aline Mukamana',email:'inkingi.owner@imena.test',phone:'0780000001'},
  {roleId:6,role:'COMPANY',name:'Jean Claude Niyonzima',email:'ishema.owner@imena.test',phone:'0780000002'},
  {roleId:5,role:'CUSTOMER',name:'Diane Uwase',email:'diane.uwase@imena.test',phone:'0780000011'},
  {roleId:5,role:'CUSTOMER',name:'Eric Niyonzima',email:'eric.niyonzima@imena.test',phone:'0780000012'},
  {roleId:5,role:'CUSTOMER',name:'Chantal Mukamana',email:'chantal.mukamana@imena.test',phone:'0780000013'}
];

async function ensureUser(run,data){
  const [existing]=await run('SELECT user_id,role_id FROM users WHERE email=?',[data.email]);
  if(existing){
    if(existing.role_id!==data.roleId)throw new Error(`Existing demo email has the wrong role: ${data.email}`);
    return {id:existing.user_id,created:false};
  }
  const temporaryPassword=password();
  const [user]=await run('INSERT INTO users(role_id,full_name,email,phone_number,password_hash) VALUES(?,?,?,?,?) RETURNING user_id',[data.roleId,data.name,data.email,data.phone,await bcrypt.hash(temporaryPassword,12)]);
  createdCredentials.push({portal:data.role,email:data.email,password:temporaryPassword});
  return {id:user.user_id,created:true};
}

try{
  const seeded=await withTransaction(async run=>{
    const users={};
    for(const data of accountData)users[data.email]=await ensureUser(run,data);
    const adminId=users['admin@imena.test'].id;

    const companyData=[
      {email:'inkingi.owner@imena.test',name:'Umurinzi Community Finance',registration:'DEMO-RDB-2026-001',emailContact:'support@umurinzi.test',phone:'0780000101',address:'KG 9 Avenue, Nyarutarama, Gasabo, Kigali',description:'Fictional Kigali lender offering working capital for small businesses.',status:'APPROVED'},
      {email:'ishema.owner@imena.test',name:'Ishema Credit Cooperative',registration:'DEMO-RDB-2026-002',emailContact:'info@ishema.test',phone:'0780000102',address:'Huye Town Centre, Southern Province, Rwanda',description:'Fictional community lender currently waiting for platform approval.',status:'PENDING'}
    ];
    const companies={};
    for(const data of companyData){
      const ownerId=users[data.email].id;
      const [company]=await run(`INSERT INTO companies(company_name,registration_number,contact_email,contact_phone,physical_address,description,owner_user_id,approval_status,reviewed_by,reviewed_at)
        VALUES(?,?,?,?,?,?,?,? ,CASE WHEN ?='APPROVED' THEN ?::integer ELSE NULL END,CASE WHEN ?='APPROVED' THEN NOW() ELSE NULL END)
        ON CONFLICT(owner_user_id) DO UPDATE SET company_name=EXCLUDED.company_name,registration_number=EXCLUDED.registration_number,contact_email=EXCLUDED.contact_email,contact_phone=EXCLUDED.contact_phone,physical_address=EXCLUDED.physical_address,description=EXCLUDED.description
        RETURNING company_id,approval_status`,[data.name,data.registration,data.emailContact,data.phone,data.address,data.description,ownerId,data.status,data.status,adminId,data.status]);
      companies[data.email]={id:company.company_id,status:company.approval_status};
    }

    const customerData=[
      {email:'diane.uwase@imena.test',nationalId:'1199000000000101',address:'Kimironko, Gasabo, Kigali',income:520000,status:'VERIFIED'},
      {email:'eric.niyonzima@imena.test',nationalId:'1199000000000102',address:'Ngoma Sector, Huye, Southern Province',income:380000,status:'PENDING'},
      {email:'chantal.mukamana@imena.test',nationalId:'1199000000000103',address:'Muhoza, Musanze, Northern Province',income:680000,status:'VERIFIED'}
    ];
    const customers={};
    for(const data of customerData){
      const user=accountData.find(item=>item.email===data.email);
      const [customer]=await run(`INSERT INTO customers(user_id,national_id_number,full_name,phone_number,email,physical_address,monthly_income_rwf,kyc_status,registered_by)
        VALUES(?,?,?,?,?,?,?,?,?) ON CONFLICT(user_id) DO UPDATE SET full_name=EXCLUDED.full_name,phone_number=EXCLUDED.phone_number,email=EXCLUDED.email,physical_address=EXCLUDED.physical_address,monthly_income_rwf=EXCLUDED.monthly_income_rwf
        RETURNING customer_id,kyc_status`,[users[data.email].id,data.nationalId,user.name,user.phone,data.email,data.address,data.income,data.status,adminId]);
      customers[data.email]={id:customer.customer_id,kycStatus:customer.kyc_status};
    }

    const products=[];
    const offers=[
      {company:'inkingi.owner@imena.test',name:'Kigali Small Business Loan',description:'Demo working capital for Kigali traders and small enterprises.',minimum:100000,maximum:2000000,rate:12,term:3,maxTerm:12,income:150000},
      {company:'inkingi.owner@imena.test',name:'Umushahara Salary Advance',description:'Demo short-term salary advance for verified borrowers.',minimum:50000,maximum:500000,rate:10,term:3,maxTerm:6,income:200000}
    ];
    for(const offer of offers){
      const companyId=companies[offer.company].id;
      let [product]=await run('SELECT product_id FROM loan_products WHERE company_id=? AND product_name=?',[companyId,offer.name]);
      if(!product)[product]=await run(`INSERT INTO loan_products(company_id,minimum_monthly_income_rwf,max_installment_income_pct,product_name,description,min_amount_rwf,max_amount_rwf,interest_rate_pct,penalty_rate_pct,default_term_months,max_term_months,requires_collateral,is_active)
        VALUES(?,?,40,?,?,?, ?,?,2,?,?,FALSE,TRUE) RETURNING product_id`,[companyId,offer.income,offer.name,offer.description,offer.minimum,offer.maximum,offer.rate,offer.term,offer.maxTerm]);
      products.push({id:product.product_id,companyId,name:offer.name});
    }

    const product=products[0];
    const [application]=await run("SELECT application_id FROM loan_applications WHERE submitted_by=? AND purpose='DEMO: Small business inventory in Kigali' LIMIT 1",[users['diane.uwase@imena.test'].id]);
    if(!application)await run("INSERT INTO loan_applications(customer_id,company_id,product_id,amount_requested_rwf,term_months,purpose,status,submitted_by) VALUES(?,?,?,?,?,'DEMO: Small business inventory in Kigali','SUBMITTED',?)",[customers['diane.uwase@imena.test'].id,product.companyId,product.id,250000,6,users['diane.uwase@imena.test'].id]);

    return {users:Object.fromEntries(Object.entries(users).map(([email,value])=>[email,{id:value.id,created:value.created}])),companies,customers,products:products.length,applications:1};
  });
  console.log(JSON.stringify({database:'Neon PostgreSQL',seeded,credentials:createdCredentials,credentialNote:createdCredentials.length?'Save these passwords; they are only printed when an account is first created.':'Demo accounts already existed; their passwords were not changed or displayed.'},null,2));
}catch(error){console.error(error);process.exitCode=1}
finally{await pool.end()}
