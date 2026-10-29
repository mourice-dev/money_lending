// DOM Elements
const fullNameInput = document.getElementById('full_name') || document.getElementById('name');
const nidInput = document.getElementById('national_id_number') || document.getElementById('nid');
const phoneInput = document.getElementById('phone_number') || document.getElementById('phone');
const emailInput = document.getElementById('email');
const addressInput = document.getElementById('physical_address') || document.getElementById('pa');
const incomeInput = document.getElementById('monthly_income_rwf');
const kycSelect = document.getElementById('kyc_status');

// Quick Sample Profiles for Testing
function fillQuickSample() {
    if (!fullNameInput || !nidInput) return;

    const sampleProfiles = [
        {
            fullName: 'Keza Diane Gasana',
            nid: '1199580045678912',
            phone: '0788345678',
            email: 'keza.diane@example.com',
            address: 'KG 17 Ave, Gasabo, Kigali',
            income: '650000',
            kyc: 'VERIFIED'
        },
        {
            fullName: 'Patrick Mugisha',
            nid: '1199180098765431',
            phone: '0783112233',
            email: 'mugisha.p@example.com',
            address: 'KK 15 Rd, Kicukiro, Kigali',
            income: '420000',
            kyc: 'PENDING'
        },
        {
            fullName: 'David Kwizera',
            nid: '1199280056789012',
            phone: '0783987654',
            email: 'david.kwizera@example.com',
            address: 'KN 3 Rd, Nyarugenge, Kigali',
            income: '850000',
            kyc: 'VERIFIED'
        }
    ];

    const p = sampleProfiles[Math.floor(Math.random() * sampleProfiles.length)];
    if (fullNameInput) fullNameInput.value = p.fullName;
    if (nidInput) nidInput.value = p.nid;
    if (phoneInput) phoneInput.value = p.phone;
    if (emailInput) emailInput.value = p.email;
    if (addressInput) addressInput.value = p.address;
    if (incomeInput) incomeInput.value = p.income;
    if (kycSelect) kycSelect.value = p.kyc;
}
