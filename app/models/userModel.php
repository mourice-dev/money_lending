<?php
/**
 * User Model
 * Maps to `users` and `roles` tables in `money_lending_db`
 * Handles Authentication, Registration, Password Hashing, Failed Attempt Lockouts, and Role Dashboards.
 */
require_once __DIR__ . '/baseModel.php';

class userModel extends BaseModel {
    private $userId;
    private $roleId;
    private $fullName;
    private $email;
    private $phoneNumber;
    private $passwordHash;
    private $isActive;

    public function __construct(
        $userId = null,
        $roleId = 5,
        $fullName = "",
        $email = "",
        $phoneNumber = "",
        $passwordHash = "",
        $isActive = 1
    ) {
        parent::__construct();
        $this->userId = $userId ? (int)$userId : null;
        $this->roleId = (int)$roleId;
        $this->fullName = trim((string)$fullName);
        $this->email = strtolower(trim((string)$email));
        $this->phoneNumber = trim((string)$phoneNumber);
        $this->passwordHash = (string)$passwordHash;
        $this->isActive = (int)$isActive;
    }

    /**
     * Implements abstract BaseModel::save()
     */
    public function save() {
        return $this->register([
            'role_id' => $this->roleId,
            'full_name' => $this->fullName,
            'email' => $this->email,
            'phone_number' => $this->phoneNumber,
            'password' => $this->passwordHash,
            'is_active' => $this->isActive
        ]);
    }

    /**
     * Authenticate a user by email and password
     */
    public function authenticate($email, $password) {
        $email = strtolower(trim((string)$email));
        $password = (string)$password;

        if (empty($email) || empty($password)) {
            return [
                'status' => 'error',
                'message' => 'Please provide both email and password.'
            ];
        }

        try {
            $stmt = $this->db->prepare("
                SELECT u.*, r.role_name, r.description AS role_description 
                FROM users u
                INNER JOIN roles r ON u.role_id = r.role_id
                WHERE LOWER(u.email) = ?
                LIMIT 1
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user) {
                return [
                    'status' => 'error',
                    'message' => 'Invalid email or password.'
                ];
            }

            // Check if account is temporarily locked
            if (!empty($user->locked_until)) {
                $lockedUntil = strtotime($user->locked_until);
                if ($lockedUntil > time()) {
                    $minutesLeft = ceil(($lockedUntil - time()) / 60);
                    return [
                        'status' => 'error',
                        'message' => "Account is locked due to too many failed login attempts. Please try again in {$minutesLeft} minute(s)."
                    ];
                }
            }

            // Verify password (supports bcrypt hash and legacy plaintext from SQL dumps)
            $passwordValid = false;
            if (password_verify($password, $user->password_hash)) {
                $passwordValid = true;
            } elseif ($password === $user->password_hash) {
                // Legacy plaintext match: automatically rehash with modern BCRYPT
                $passwordValid = true;
                $newHash = password_hash($password, PASSWORD_BCRYPT);
                $updateHashStmt = $this->db->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
                $updateHashStmt->execute([$newHash, $user->user_id]);
                $user->password_hash = $newHash;
            }

            if (!$passwordValid) {
                $newAttempts = (int)$user->failed_attempts + 1;
                $lockSql = "";
                $params = [$newAttempts, $user->user_id];

                if ($newAttempts >= 5) {
                    $lockUntilTime = date('Y-m-d H:i:s', strtotime('+15 minutes'));
                    $lockStmt = $this->db->prepare("UPDATE users SET failed_attempts = ?, locked_until = ? WHERE user_id = ?");
                    $lockStmt->execute([$newAttempts, $lockUntilTime, $user->user_id]);
                    $this->logAudit($user->user_id, 'LOGIN_FAILED_LOCKED', 'users', $user->user_id, "5 failed attempts. Locked until {$lockUntilTime}.");
                    return [
                        'status' => 'error',
                        'message' => 'Too many failed login attempts. Your account has been locked for 15 minutes.'
                    ];
                } else {
                    $failStmt = $this->db->prepare("UPDATE users SET failed_attempts = ? WHERE user_id = ?");
                    $failStmt->execute([$newAttempts, $user->user_id]);
                    $this->logAudit($user->user_id, 'LOGIN_FAILED', 'users', $user->user_id, "Failed attempt {$newAttempts}/5");
                    return [
                        'status' => 'error',
                        'message' => 'Invalid email or password. (' . (5 - $newAttempts) . ' attempt(s) remaining before temporary lockout)'
                    ];
                }
            }

            // Check if active
            if ((int)$user->is_active !== 1) {
                if (strtoupper($user->role_name ?? '') === 'MANAGER') {
                    $companyStmt = $this->db->prepare("SELECT approval_status FROM companies WHERE owner_user_id = ? LIMIT 1");
                    $companyStmt->execute([$user->user_id]);
                    $company = $companyStmt->fetch();
                    if ($company && strtoupper($company->approval_status) === 'PENDING') {
                        return ['status' => 'error', 'message' => 'Your company registration is awaiting super admin approval.'];
                    }
                }
                return [
                    'status' => 'error',
                    'message' => 'Your account has been deactivated. Please contact the administrator.'
                ];
            }

            // Successful login: reset attempts and record last login
            $resetStmt = $this->db->prepare("
                UPDATE users 
                SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW() 
                WHERE user_id = ?
            ");
            $resetStmt->execute([$user->user_id]);

            // Audit log
            $this->logAudit($user->user_id, 'LOGIN', 'users', $user->user_id, 'User successfully authenticated.');

            // Fetch linked customer record if customer
            $customerStmt = $this->db->prepare("SELECT * FROM customers WHERE user_id = ? LIMIT 1");
            $customerStmt->execute([$user->user_id]);
            $customer = $customerStmt->fetch();

            return [
                'status' => 'success',
                'user' => $user,
                'customer' => $customer
            ];
        } catch (Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Register a new user in `users` (and optionally link/create borrower in `customers`)
     */
    public function register($data) {
        $fullName = trim($data['full_name'] ?? '');
        $email = strtolower(trim($data['email'] ?? ''));
        $phone = trim($data['phone_number'] ?? '');
        $password = (string)($data['password'] ?? '');
        $roleId = !empty($data['role_id']) ? (int)$data['role_id'] : 5; // Default to CUSTOMER

        if (empty($fullName)) {
            return ['status' => 'error', 'message' => 'Full name is required.'];
        }
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['status' => 'error', 'message' => 'A valid email address is required.'];
        }
        if (empty($password) || strlen($password) < 6) {
            return ['status' => 'error', 'message' => 'Password must be at least 6 characters long.'];
        }

        try {
            // Check uniqueness of email
            $checkStmt = $this->db->prepare("SELECT user_id FROM users WHERE LOWER(email) = ? LIMIT 1");
            $checkStmt->execute([$email]);
            if ($checkStmt->fetch()) {
                return ['status' => 'error', 'message' => 'This email address is already registered. Please log in instead.'];
            }

            // Verify role exists
            $roleCheck = $this->db->prepare("SELECT role_name FROM roles WHERE role_id = ?");
            $roleCheck->execute([$roleId]);
            $role = $roleCheck->fetch();
            if (!$role) {
                $roleId = 5; // Fallback to CUSTOMER
            }

            // Hash password securely with BCRYPT
            $hash = password_hash($password, PASSWORD_BCRYPT);

            $stmt = $this->db->prepare("
                INSERT INTO users (
                    role_id, full_name, email, phone_number, password_hash, is_active, failed_attempts, created_at
                ) VALUES (?, ?, ?, ?, ?, 1, 0, NOW())
            ");
            $stmt->execute([
                $roleId,
                $fullName,
                $email,
                $phone ?: null,
                $hash
            ]);

            $newUserId = (int)$this->db->lastInsertId();

            // If registering as CUSTOMER or customer info is provided, link/create customer record
            $customerId = null;
            if ($roleId === 5 || !empty($data['national_id_number'])) {
                $nid = trim($data['national_id_number'] ?? '');
                $address = trim($data['physical_address'] ?? 'Kigali, Rwanda');
                $income = !empty($data['monthly_income_rwf']) ? (float)$data['monthly_income_rwf'] : 0.0;
                $kyc = !empty($data['kyc_status']) ? $data['kyc_status'] : 'PENDING';

                if (!empty($nid)) {
                    // Check if customer with this NID already exists without a user_id
                    $custCheck = $this->db->prepare("SELECT customer_id FROM customers WHERE national_id_number = ? LIMIT 1");
                    $custCheck->execute([$nid]);
                    $existingCust = $custCheck->fetch();

                    if ($existingCust) {
                        $linkStmt = $this->db->prepare("UPDATE customers SET user_id = ?, email = COALESCE(email, ?) WHERE customer_id = ?");
                        $linkStmt->execute([$newUserId, $email, $existingCust->customer_id]);
                        $customerId = $existingCust->customer_id;
                    } else {
                        $insertCust = $this->db->prepare("
                            INSERT INTO customers (
                                user_id, national_id_number, full_name, phone_number, email, physical_address, monthly_income_rwf, kyc_status, created_at
                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                        ");
                        $insertCust->execute([
                            $newUserId,
                            $nid,
                            $fullName,
                            $phone ?: '0780000000',
                            $email,
                            $address,
                            $income,
                            $kyc
                        ]);
                        $customerId = (int)$this->db->lastInsertId();
                    }
                }
            }

            // Log registration to audit_logs
            $this->logAudit($newUserId, 'USER_REGISTERED', 'users', $newUserId, "User {$fullName} registered with role ID {$roleId}.");

            return [
                'status' => 'success',
                'message' => 'Account created successfully!',
                'user_id' => $newUserId,
                'customer_id' => $customerId
            ];
        } catch (Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Registration failed: ' . $e->getMessage()
            ];
        }
    }

    /** Create a company and its initial manager account, pending super-admin approval. */
    public function registerCompany($data) {
        $companyName = trim($data['company_name'] ?? '');
        $fullName = trim($data['full_name'] ?? '');
        $email = strtolower(trim($data['email'] ?? ''));
        $phone = trim($data['phone_number'] ?? '');
        $registrationNumber = trim($data['registration_number'] ?? '');
        $contactEmail = strtolower(trim($data['contact_email'] ?? ''));
        $contactPhone = trim($data['contact_phone'] ?? $phone);
        $address = trim($data['physical_address'] ?? '');
        $description = trim($data['description'] ?? '');
        $password = (string)($data['password'] ?? '');
        if ($companyName === '' || $fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6 || $registrationNumber === '' || !filter_var($contactEmail, FILTER_VALIDATE_EMAIL) || $contactPhone === '' || $address === '') {
            return ['status' => 'error', 'message' => 'Enter the company registration number, public contact email and phone, business address, your name, a valid login email, and a password of at least 6 characters.'];
        }
        try {
            $check = $this->db->prepare('SELECT user_id FROM users WHERE LOWER(email) = ? LIMIT 1');
            $check->execute([$email]);
            if ($check->fetch()) return ['status' => 'error', 'message' => 'This email address is already registered.'];
            $this->db->beginTransaction();
            $stmt = $this->db->prepare("INSERT INTO users (role_id, full_name, email, phone_number, password_hash, is_active, failed_attempts, created_at) VALUES (2, ?, ?, ?, ?, 0, 0, NOW())");
            $stmt->execute([$fullName, $email, $phone ?: null, password_hash($password, PASSWORD_BCRYPT)]);
            $ownerId = (int)$this->db->lastInsertId();
            $companyStmt = $this->db->prepare("INSERT INTO companies (company_name, owner_user_id, approval_status, registration_number, contact_email, contact_phone, physical_address, website, description, created_at) VALUES (?, ?, 'PENDING', ?, ?, ?, ?, ?, ?, NOW())");
            $companyStmt->execute([$companyName, $ownerId, $registrationNumber, $contactEmail, $contactPhone, $address, trim($data['website'] ?? ''), $description]);
            $companyId = (int)$this->db->lastInsertId();
            $this->db->commit();
            $this->logAudit($ownerId, 'COMPANY_REGISTRATION_SUBMITTED', 'companies', $companyId, "Company {$companyName} submitted for approval.");
            return ['status' => 'success', 'company_id' => $companyId];
        } catch (Exception $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            return ['status' => 'error', 'message' => 'Company registration failed: ' . $e->getMessage()];
        }
    }

    public function getPendingCompanies() {
        try {
            return $this->db->query("SELECT c.*, u.full_name AS owner_name, u.email AS owner_email FROM companies c JOIN users u ON u.user_id = c.owner_user_id WHERE c.approval_status = 'PENDING' ORDER BY c.company_id ASC")->fetchAll();
        } catch (PDOException $e) {
            // A missing onboarding migration should not take down the entire dashboard.
            return null;
        }
    }

    public function decideCompany($companyId, $approved, $adminId) {
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare("SELECT owner_user_id FROM companies WHERE company_id = ? AND approval_status = 'PENDING' FOR UPDATE");
            $stmt->execute([(int)$companyId]);
            $company = $stmt->fetch();
            if (!$company) { $this->db->rollBack(); return false; }
            $status = $approved ? 'APPROVED' : 'REJECTED';
            $update = $this->db->prepare('UPDATE companies SET approval_status = ?, reviewed_by = ?, reviewed_at = NOW() WHERE company_id = ?');
            $update->execute([$status, (int)$adminId, (int)$companyId]);
            $userUpdate = $this->db->prepare('UPDATE users SET is_active = ? WHERE user_id = ?');
            $userUpdate->execute([$approved ? 1 : 0, $company->owner_user_id]);
            $this->db->commit();
            $this->logAudit($adminId, 'COMPANY_' . $status, 'companies', $companyId, "Company registration {$status}.");
            return true;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            return false;
        }
    }

    public function getCompanyForOwner($userId) {
        $stmt = $this->db->prepare('SELECT * FROM companies WHERE owner_user_id = ? LIMIT 1');
        $stmt->execute([(int)$userId]);
        return $stmt->fetch() ?: null;
    }

    public function updateCompanyProfile($userId, $data) {
        $company = $this->getCompanyForOwner($userId);
        if (!$company || $company->approval_status !== 'APPROVED') return false;
        $stmt = $this->db->prepare('UPDATE companies SET company_name = ?, registration_number = ?, contact_email = ?, contact_phone = ?, physical_address = ?, website = ?, description = ? WHERE company_id = ?');
        return $stmt->execute([
            trim($data['company_name'] ?? $company->company_name),
            trim($data['registration_number'] ?? ''), trim($data['contact_email'] ?? ''),
            trim($data['contact_phone'] ?? ''), trim($data['physical_address'] ?? ''),
            trim($data['website'] ?? ''), trim($data['description'] ?? ''), (int)$company->company_id
        ]);
    }

    public function saveCompanyProduct($userId, $data) {
        $company = $this->getCompanyForOwner($userId);
        $name = trim($data['product_name'] ?? '');
        $min = (float)($data['min_amount_rwf'] ?? 0);
        $max = (float)($data['max_amount_rwf'] ?? 0);
        $rate = (float)($data['interest_rate_pct'] ?? -1);
        $term = (int)($data['default_term_months'] ?? 0);
        $maxTerm = (int)($data['max_term_months'] ?? 0);
        if (!$company || $company->approval_status !== 'APPROVED' || $name === '' || $min <= 0 || $max < $min || $rate < 0 || $term < 1 || $maxTerm < $term) return false;
        $maxIncomeShare = (float)($data['max_installment_income_pct'] ?? 40);
        if ($maxIncomeShare <= 0 || $maxIncomeShare > 100) return false;
        $stmt = $this->db->prepare('INSERT INTO loan_products (company_id, product_name, description, min_amount_rwf, max_amount_rwf, interest_rate_pct, penalty_rate_pct, default_term_months, max_term_months, requires_collateral, minimum_monthly_income_rwf, max_installment_income_pct, eligibility_criteria, required_documents, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())');
        return $stmt->execute([(int)$company->company_id, $name, trim($data['description'] ?? ''), $min, $max, $rate, max(0, (float)($data['penalty_rate_pct'] ?? 0)), $term, $maxTerm, !empty($data['requires_collateral']) ? 1 : 0, max(0, (float)($data['minimum_monthly_income_rwf'] ?? 0)), $maxIncomeShare, trim($data['eligibility_criteria'] ?? ''), trim($data['required_documents'] ?? '')]);
    }

    public function getAvailableCompanyProducts() {
        $stmt = $this->db->query("SELECT lp.*, co.company_id AS lender_company_id, co.company_name, co.description AS company_description, co.registration_number, co.contact_email, co.contact_phone, co.physical_address, co.website FROM companies co LEFT JOIN loan_products lp ON lp.company_id = co.company_id AND lp.is_active = 1 WHERE co.approval_status = 'APPROVED' ORDER BY co.company_name, lp.product_name");
        return $stmt->fetchAll();
    }

    public function submitLoanApplication($userId, $productId, $amount, $term, $purpose) {
        $customer = $this->db->prepare('SELECT customer_id, monthly_income_rwf FROM customers WHERE user_id = ? LIMIT 1');
        $customer->execute([(int)$userId]);
        $customer = $customer->fetch();
        if (!$customer) return ['status' => 'error', 'message' => 'Complete your customer profile before applying.'];
        $productStmt = $this->db->prepare("SELECT min_amount_rwf, max_amount_rwf, default_term_months, max_term_months, interest_rate_pct, minimum_monthly_income_rwf, max_installment_income_pct FROM loan_products lp JOIN companies c ON c.company_id = lp.company_id WHERE lp.product_id = ? AND lp.is_active = 1 AND c.approval_status = 'APPROVED'");
        $productStmt->execute([(int)$productId]);
        $product = $productStmt->fetch();
        if (!$product || $amount < (float)$product->min_amount_rwf || $amount > (float)$product->max_amount_rwf || $term < (int)$product->default_term_months || $term > (int)$product->max_term_months) {
            return ['status' => 'error', 'message' => 'Choose an available loan and enter an amount and term within its published limits.'];
        }
        $monthlyIncome = (float)$customer->monthly_income_rwf;
        if ($monthlyIncome <= 0) return ['status' => 'error', 'message' => 'Add your monthly income to your customer profile before applying.'];
        if ($monthlyIncome < (float)$product->minimum_monthly_income_rwf) return ['status' => 'error', 'message' => 'Your monthly income is below this lender’s stated minimum qualification.'];
        $estimatedMonthlyPayment = ($amount + ($amount * ((float)$product->interest_rate_pct / 100) * ($term / 12))) / $term;
        $incomeShare = ($estimatedMonthlyPayment / $monthlyIncome) * 100;
        if ($incomeShare > (float)$product->max_installment_income_pct) return ['status' => 'error', 'message' => 'This amount is above the lender’s repayment-to-income limit. Try a smaller amount or a longer term.'];
        $stmt = $this->db->prepare("INSERT INTO loan_applications (customer_id, product_id, amount_requested_rwf, term_months, purpose, status, submitted_by, submission_date) VALUES (?, ?, ?, ?, ?, 'SUBMITTED', ?, NOW())");
        $stmt->execute([(int)$customer->customer_id, (int)$productId, $amount, $term, trim($purpose), (int)$userId]);
        return ['status' => 'success', 'message' => 'Your application was sent to the lending company.'];
    }

    public function updateCustomerIncome($userId, $monthlyIncome) {
        if ($monthlyIncome <= 0) return false;
        $stmt = $this->db->prepare('UPDATE customers SET monthly_income_rwf = ? WHERE user_id = ?');
        return $stmt->execute([(float)$monthlyIncome, (int)$userId]) && $stmt->rowCount() >= 0;
    }

    public function decideCompanyApplication($userId, $applicationId, $decision, $notes) {
        $company = $this->getCompanyForOwner($userId);
        if (!$company || $company->approval_status !== 'APPROVED') return false;
        $status = $decision === 'approve' ? 'APPROVED' : 'REJECTED';
        $stmt = $this->db->prepare("UPDATE loan_applications la JOIN loan_products lp ON lp.product_id = la.product_id SET la.status = ?, la.reviewed_by = ?, la.decision_date = NOW(), la.manager_notes = ? WHERE la.application_id = ? AND lp.company_id = ? AND la.status IN ('SUBMITTED','UNDER_REVIEW')");
        return $stmt->execute([$status, (int)$userId, trim($notes), (int)$applicationId, (int)$company->company_id]) && $stmt->rowCount() === 1;
    }

    /**
     * Get all users with their role details
     */
    public function getAllWithRoles() {
        try {
            $stmt = $this->db->prepare("
                SELECT u.user_id, u.role_id, u.full_name, u.email, u.phone_number, 
                       u.is_active, u.failed_attempts, u.locked_until, u.last_login_at, u.created_at,
                       r.role_name, r.description AS role_description,
                       c.customer_id, c.national_id_number, c.kyc_status
                FROM users u
                INNER JOIN roles r ON u.role_id = r.role_id
                LEFT JOIN customers c ON c.user_id = u.user_id
                ORDER BY u.user_id ASC
            ");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Get user by ID with role name
     */
    public function getById($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT u.*, r.role_name, r.description AS role_description,
                       c.customer_id, c.national_id_number, c.kyc_status, c.monthly_income_rwf
                FROM users u
                INNER JOIN roles r ON u.role_id = r.role_id
                LEFT JOIN customers c ON c.user_id = u.user_id
                WHERE u.user_id = ?
                LIMIT 1
            ");
            $stmt->execute([(int)$userId]);
            return $stmt->fetch();
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Get all roles available in the system
     */
    public function getRoles() {
        try {
            $stmt = $this->db->prepare("SELECT * FROM roles ORDER BY role_id ASC");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Toggle active status of a user
     */
    public function toggleActiveStatus($userId) {
        try {
            $stmt = $this->db->prepare("UPDATE users SET is_active = IF(is_active = 1, 0, 1) WHERE user_id = ?");
            $result = $stmt->execute([(int)$userId]);
            $this->logAudit($userId, 'USER_STATUS_TOGGLED', 'users', $userId, 'User active status was toggled.');
            return $result;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Log system actions to `audit_logs` table
     */
    public function logAudit($userId, $action, $table = null, $entityId = null, $details = null) {
        try {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $stmt = $this->db->prepare("
                INSERT INTO audit_logs (user_id, action_performed, entity_table, entity_id, ip_address, details, created_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $userId ? (int)$userId : null,
                substr($action, 0, 80),
                $table ? substr($table, 0, 64) : null,
                $entityId ? (int)$entityId : null,
                substr($ip, 0, 45),
                $details
            ]);
        } catch (Exception $e) {
            // Silently ignore audit log errors to prevent blocking primary transactions
        }
    }

    /**
     * Get recent audit logs
     */
    public function getRecentAuditLogs($limit = 8) {
        try {
            $stmt = $this->db->prepare("
                SELECT a.*, u.full_name, u.email, r.role_name
                FROM audit_logs a
                LEFT JOIN users u ON a.user_id = u.user_id
                LEFT JOIN roles r ON u.role_id = r.role_id
                ORDER BY a.audit_id DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Get customized Dashboard statistics and datasets tailored to each user role
     */
    public function getDashboardStats($roleName, $userId = null) {
        $stats = [
            'role_name' => $roleName,
            'kpis' => [],
            'tables' => [],
            'meta' => []
        ];

        try {
            switch (strtoupper($roleName)) {
                case 'SUPER_ADMIN':
                    // Total users
                    $totalUsers = (int)$this->db->query("SELECT COUNT(*) FROM users")->fetchColumn();
                    $activeUsers = (int)$this->db->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn();
                    $totalCustomers = (int)$this->db->query("SELECT COUNT(*) FROM customers")->fetchColumn();
                    $totalLoans = (int)$this->db->query("SELECT COUNT(*) FROM loans")->fetchColumn();
                    
                    $totalDisbursed = (float)$this->db->query("SELECT COALESCE(SUM(amount_rwf), 0) FROM disbursements")->fetchColumn();
                    $totalCollected = (float)$this->db->query("SELECT COALESCE(SUM(amount_paid_rwf), 0) FROM payments")->fetchColumn();

                    $stats['kpis'] = [
                        ['label' => 'Total Users', 'value' => number_format($totalUsers), 'badge' => "{$activeUsers} active", 'color' => '#3b82f6'],
                        ['label' => 'Registered Borrowers', 'value' => number_format($totalCustomers), 'badge' => 'Customers', 'color' => '#10b981'],
                        ['label' => 'Capital Disbursed', 'value' => 'RWF ' . number_format($totalDisbursed, 0), 'badge' => 'Disbursements', 'color' => '#8b5cf6'],
                        ['label' => 'Total Repayments', 'value' => 'RWF ' . number_format($totalCollected, 0), 'badge' => 'Collections', 'color' => '#059669'],
                    ];

                    $stats['users_list'] = $this->getAllWithRoles();
                    $stats['audit_feed'] = $this->getRecentAuditLogs(8);
                    break;

                case 'MANAGER':
                    $company = $this->getCompanyForOwner($userId);
                    $stats['company'] = $company;
                    $stats['company_products'] = [];
                    $stats['applications'] = [];
                    if ($company && $company->approval_status === 'APPROVED') {
                        $count = $this->db->prepare("SELECT COUNT(*) FROM loan_applications la JOIN loan_products lp ON lp.product_id = la.product_id WHERE lp.company_id = ?");
                        $count->execute([(int)$company->company_id]);
                        $totalApps = (int)$count->fetchColumn();
                        $pending = $this->db->prepare("SELECT COUNT(*) FROM loan_applications la JOIN loan_products lp ON lp.product_id = la.product_id WHERE lp.company_id = ? AND la.status IN ('SUBMITTED','UNDER_REVIEW')");
                        $pending->execute([(int)$company->company_id]);
                        $pendingApps = (int)$pending->fetchColumn();
                        $products = $this->db->prepare('SELECT * FROM loan_products WHERE company_id = ? ORDER BY created_at DESC');
                        $products->execute([(int)$company->company_id]);
                        $stats['company_products'] = $products->fetchAll();
                        $apps = $this->db->prepare("SELECT la.*, c.full_name AS customer_name, c.phone_number, c.email AS customer_email, c.national_id_number, c.monthly_income_rwf, c.kyc_status, lp.product_name FROM loan_applications la JOIN customers c ON c.customer_id = la.customer_id JOIN loan_products lp ON lp.product_id = la.product_id WHERE lp.company_id = ? ORDER BY la.application_id DESC LIMIT 30");
                        $apps->execute([(int)$company->company_id]);
                        $stats['applications'] = $apps->fetchAll();
                        $stats['kpis'] = [
                            ['label' => 'Open applications', 'value' => number_format($pendingApps), 'badge' => 'Needs review', 'color' => '#568203'],
                            ['label' => 'Total applications', 'value' => number_format($totalApps), 'badge' => 'For your company', 'color' => '#4b5320'],
                        ['label' => 'Loan offers', 'value' => number_format(count($stats['company_products'])), 'badge' => 'Published and draft', 'color' => '#8db600'],
                        ];
                    } else {
                        $stats['kpis'] = [['label' => 'Company status', 'value' => $company ? $company->approval_status : 'Not set up', 'badge' => 'Super admin approval', 'color' => '#4b5320']];
                    }
                    break;

                case 'ACCOUNTANT':
                    $totalDisbursed = (float)$this->db->query("SELECT COALESCE(SUM(amount_rwf), 0) FROM disbursements")->fetchColumn();
                    $totalCollected = (float)$this->db->query("SELECT COALESCE(SUM(amount_paid_rwf), 0) FROM payments")->fetchColumn();
                    $disbursementCount = (int)$this->db->query("SELECT COUNT(*) FROM disbursements")->fetchColumn();
                    $paymentCount = (int)$this->db->query("SELECT COUNT(*) FROM payments")->fetchColumn();
                    $pendingDisburse = (int)$this->db->query("SELECT COUNT(*) FROM loans WHERE status = 'APPROVED'")->fetchColumn();

                    $stats['kpis'] = [
                        ['label' => 'Total Disbursed', 'value' => 'RWF ' . number_format($totalDisbursed, 0), 'badge' => "{$disbursementCount} payouts", 'color' => '#8b5cf6'],
                        ['label' => 'Total Collected', 'value' => 'RWF ' . number_format($totalCollected, 0), 'badge' => "{$paymentCount} receipts", 'color' => '#059669'],
                        ['label' => 'Awaiting Payout', 'value' => number_format($pendingDisburse), 'badge' => 'Approved loans', 'color' => '#f59e0b'],
                        ['label' => 'Net Liquidity Flow', 'value' => 'RWF ' . number_format($totalCollected - $totalDisbursed, 0), 'badge' => 'Cash flow', 'color' => '#2563eb'],
                    ];

                    // Daily collections view or recent payments
                    $stmtPayments = $this->db->query("
                        SELECT p.*, l.customer_id, c.full_name AS customer_name, u.full_name AS cashier_name
                        FROM payments p
                        JOIN loans l ON p.loan_id = l.loan_id
                        JOIN customers c ON l.customer_id = c.customer_id
                        LEFT JOIN users u ON p.received_by_user_id = u.user_id
                        ORDER BY p.payment_id DESC LIMIT 10
                    ");
                    $stats['recent_payments'] = $stmtPayments ? $stmtPayments->fetchAll() : [];
                    break;

                case 'RECOVERY_OFFICER':
                    $overdueLoans = (int)$this->db->query("SELECT COUNT(*) FROM loans WHERE status = 'OVERDUE'")->fetchColumn();
                    $overdueBalance = (float)$this->db->query("SELECT COALESCE(SUM(outstanding_balance_rwf), 0) FROM loans WHERE status = 'OVERDUE'")->fetchColumn();
                    $totalPenalties = (float)$this->db->query("SELECT COALESCE(SUM(amount_rwf), 0) FROM penalties WHERE status IN ('UNPAID', 'PARTIALLY_PAID')")->fetchColumn();
                    $contactsLogged = (int)$this->db->query("SELECT COUNT(*) FROM recovery_logs")->fetchColumn();

                    $stats['kpis'] = [
                        ['label' => 'Overdue Loans', 'value' => number_format($overdueLoans), 'badge' => 'Action required', 'color' => '#dc2626'],
                        ['label' => 'At-Risk Balance', 'value' => 'RWF ' . number_format($overdueBalance, 0), 'badge' => 'Principal + Int', 'color' => '#ef4444'],
                        ['label' => 'Accrued Penalties', 'value' => 'RWF ' . number_format($totalPenalties, 0), 'badge' => 'Unpaid fees', 'color' => '#b45309'],
                        ['label' => 'Borrower Contacts', 'value' => number_format($contactsLogged), 'badge' => 'Logs recorded', 'color' => '#0284c7'],
                    ];

                    // Aging table
                    $stmtAging = $this->db->query("
                        SELECT l.loan_id, c.customer_id, c.full_name, c.phone_number, l.outstanding_balance_rwf, l.status
                        FROM loans l
                        JOIN customers c ON l.customer_id = c.customer_id
                        WHERE l.status IN ('OVERDUE', 'ACTIVE')
                        ORDER BY l.loan_id DESC LIMIT 10
                    ");
                    $stats['aging_queue'] = $stmtAging ? $stmtAging->fetchAll() : [];

                    // Recent recovery logs
                    $stmtRec = $this->db->query("
                        SELECT rl.*, u.full_name AS officer_name
                        FROM recovery_logs rl
                        LEFT JOIN users u ON rl.officer_user_id = u.user_id
                        ORDER BY rl.log_id DESC LIMIT 8
                    ");
                    $stats['recovery_logs'] = $stmtRec ? $stmtRec->fetchAll() : [];
                    break;

                case 'CUSTOMER':
                    // Borrower's own profile and loans
                    $customerInfo = null;
                    if ($userId) {
                        $stmtCust = $this->db->prepare("SELECT * FROM customers WHERE user_id = ? LIMIT 1");
                        $stmtCust->execute([(int)$userId]);
                        $customerInfo = $stmtCust->fetch();
                    }

                    $stats['customer_info'] = $customerInfo;
                    $custId = $customerInfo ? $customerInfo->customer_id : 0;

                    $myLoans = [];
                    $myBalance = 0.0;
                    $activeLoansCount = 0;
                    $myReceipts = [];
                    $schedules = [];

                    if ($custId) {
                        $stmtLoans = $this->db->prepare("SELECT * FROM loans WHERE customer_id = ? ORDER BY loan_id DESC");
                        $stmtLoans->execute([$custId]);
                        $myLoans = $stmtLoans->fetchAll();

                        foreach ($myLoans as $ln) {
                            if (in_array($ln->status, ['ACTIVE', 'DISBURSED', 'OVERDUE'])) {
                                $myBalance += (float)$ln->outstanding_balance_rwf;
                                $activeLoansCount++;
                            }
                        }

                        // Repayment schedule
                        $stmtSched = $this->db->prepare("
                            SELECT rs.*, l.status AS loan_status 
                            FROM repayment_schedules rs
                            JOIN loans l ON rs.loan_id = l.loan_id
                            WHERE l.customer_id = ?
                            ORDER BY rs.due_date ASC LIMIT 12
                        ");
                        $stmtSched->execute([$custId]);
                        $schedules = $stmtSched->fetchAll();

                        // Payments / receipts
                        $stmtPay = $this->db->prepare("
                            SELECT p.* 
                            FROM payments p
                            JOIN loans l ON p.loan_id = l.loan_id
                            WHERE l.customer_id = ?
                            ORDER BY p.payment_id DESC LIMIT 10
                        ");
                        $stmtPay->execute([$custId]);
                        $myReceipts = $stmtPay->fetchAll();
                    }

                    $stats['kpis'] = [
                        ['label' => 'KYC Status', 'value' => $customerInfo ? $customerInfo->kyc_status : 'PENDING', 'badge' => 'Verification', 'color' => '#10b981'],
                        ['label' => 'Total Outstanding', 'value' => 'RWF ' . number_format($myBalance, 0), 'badge' => 'Active balance', 'color' => '#dc2626'],
                        ['label' => 'Active Loans', 'value' => number_format($activeLoansCount), 'badge' => 'Facility', 'color' => '#3b82f6'],
                        ['label' => 'Monthly Income', 'value' => 'RWF ' . number_format($customerInfo ? (float)$customerInfo->monthly_income_rwf : 0, 0), 'badge' => 'Declared', 'color' => '#6b7280'],
                    ];

                    $stats['my_loans'] = $myLoans;
                    $stats['schedules'] = $schedules;
                    $stats['my_receipts'] = $myReceipts;
                    $stats['available_products'] = $this->getAvailableCompanyProducts();
                    $myApps = [];
                    if ($custId) {
                        $stmtApps = $this->db->prepare("SELECT la.*, lp.product_name, co.company_name FROM loan_applications la JOIN loan_products lp ON lp.product_id = la.product_id JOIN companies co ON co.company_id = lp.company_id WHERE la.customer_id = ? ORDER BY la.application_id DESC LIMIT 20");
                        $stmtApps->execute([(int)$custId]);
                        $myApps = $stmtApps->fetchAll();
                    }
                    $stats['my_applications'] = $myApps;
                    break;
            }
        } catch (Exception $e) {
            $stats['error'] = $e->getMessage();
        }

        return $stats;
    }
}
?>
