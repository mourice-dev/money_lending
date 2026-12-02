import { Router } from 'express';
import * as Company from '../controllers/companyController.js';
import { authenticate, authorize } from '../middleware/auth.js';
import { requireApprovedCompany } from '../middleware/companyAccess.js';

const router=Router();
router.use(authenticate,authorize('COMPANY'),requireApprovedCompany);
router.get('/dashboard',Company.dashboard);
router.get('/products',Company.products);
router.post('/products',Company.createProduct);
router.get('/products/:id',Company.product);
router.put('/products/:id',Company.updateProduct);
router.delete('/products/:id',Company.deleteProduct);
router.get('/applications',Company.applications);
router.patch('/applications/:id',Company.reviewApplication);
router.get('/loans',Company.loans);
router.post('/loans/:id/disbursements',Company.disburse);
router.post('/loans/:id/repayments',Company.repayment);
export default router;
