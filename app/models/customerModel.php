<?php
/**
 * Customer Model
 * Maps to `customers` table in `money_lending_db`
 * Columns: customer_id, user_id, national_id_number, full_name, phone_number, email,
 *          physical_address, monthly_income_rwf, kyc_status, registered_by, created_at, updated_at
 */
class customerModel extends BaseModel {
    private $customerId;
    private $userId;
    private $nationalIdNumber;
    private $fullName;
    private $phoneNumber;
    private $email;
    private $physicalAddress;
    private $monthlyIncomeRwf;
    private $kycStatus;
    private $registeredBy;

    public function __construct(
        $customerId = null,
        $userId = null,
        $nationalIdNumber = "",
        $fullName = "",
        $phoneNumber = "",
        $email = null,
        $physicalAddress = "",
        $monthlyIncomeRwf = 0.0,
        $kycStatus = "PENDING",
        $registeredBy = null
    ) {
        parent::__construct();
        $this->customerId = $customerId;
        $this->userId = (!empty($userId) && is_numeric($userId)) ? (int)$userId : null;
        $this->nationalIdNumber = trim((string)$nationalIdNumber);
        $this->fullName = trim((string)$fullName);
        $this->phoneNumber = trim((string)$phoneNumber);
        $this->email = !empty($email) ? trim((string)$email) : null;
        $this->physicalAddress = trim((string)$physicalAddress);
        $this->monthlyIncomeRwf = is_numeric($monthlyIncomeRwf) ? (float)$monthlyIncomeRwf : 0.0;
        $this->kycStatus = in_array(strtoupper((string)$kycStatus), ['PENDING', 'VERIFIED', 'REJECTED']) 
            ? strtoupper((string)$kycStatus) 
            : 'PENDING';
        $this->registeredBy = (!empty($registeredBy) && is_numeric($registeredBy)) ? (int)$registeredBy : null;
    }

    public function save() {
        try {
            $stm = $this->db->prepare(
                "INSERT INTO customers (
                    user_id,
                    national_id_number,
                    full_name,
                    phone_number,
                    email,
                    physical_address,
                    monthly_income_rwf,
                    kyc_status,
                    registered_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $stm->execute([
                $this->userId,
                $this->nationalIdNumber,
                $this->fullName,
                $this->phoneNumber,
                $this->email,
                $this->physicalAddress,
                $this->monthlyIncomeRwf,
                $this->kycStatus,
                $this->registeredBy
            ]);

            return [
                "status" => "success",
                "message" => $this->db->lastInsertId()
            ];
        } catch (Exception $e) {
            return [
                "status" => "error",
                "message" => $e->getMessage()
            ];
        }
    }

    public function getAll() {
        try {
            $stm = $this->db->prepare("SELECT * FROM customers ORDER BY customer_id DESC");
            $stm->execute();
            return $stm->fetchAll(PDO::FETCH_OBJ);
        } catch (Exception $e) {
            return [];
        }
    }

    public function getById($id) {
        try {
            $stm = $this->db->prepare("SELECT * FROM customers WHERE customer_id = ?");
            $stm->execute([$id]);
            return $stm->fetch(PDO::FETCH_OBJ);
        } catch (Exception $e) {
            return null;
        }
    }

    public function update() {
        // Reserved for profile updates
    }

    public function delete($id = null) {
        $targetId = $id ?: $this->customerId;
        if (!$targetId) return false;
        try {
            $stm = $this->db->prepare("DELETE FROM customers WHERE customer_id = ?");
            return $stm->execute([$targetId]);
        } catch (Exception $e) {
            return false;
        }
    }
}
?>