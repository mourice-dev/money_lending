import { Router } from 'express';
import * as Customer from '../controllers/customerController.js';
import { authenticate, authorize } from '../middleware/auth.js';

const router=Router();
router.use(authenticate,authorize('CUSTOMER'));
router.get('/dashboard',Customer.dashboard);
router.post('/applications',Customer.apply);
router.get('/loans/:id/payments',Customer.payments);
router.get('/credit-score',Customer.creditScore);
export default router;
