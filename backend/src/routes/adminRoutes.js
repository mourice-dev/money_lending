import { Router } from 'express';
import * as Admin from '../controllers/adminController.js';
import { authenticate, authorize } from '../middleware/auth.js';

const router=Router();
router.use(authenticate,authorize('SUPER_ADMIN'));
router.get('/overview',Admin.overview);
router.get('/users',Admin.users);
router.patch('/customers/:id/kyc',Admin.kyc);
router.patch('/users/:id/status',Admin.userStatus);
router.delete('/users/:id',Admin.deleteUser);
router.get('/companies',Admin.companies);
router.patch('/companies/:id/status',Admin.companyStatus);
router.delete('/companies/:id',Admin.deleteCompany);
export default router;
