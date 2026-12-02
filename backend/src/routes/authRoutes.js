import { Router } from 'express';
import rateLimit from 'express-rate-limit';
import * as Auth from '../controllers/authController.js';
import { authenticate } from '../middleware/auth.js';

const router=Router();
router.use(rateLimit({windowMs:15*60*1000,limit:30}));
router.post('/register/customer',Auth.registerCustomer);
router.post('/register/company',Auth.registerCompany);
router.post('/login',Auth.login);
router.get('/me',authenticate,Auth.me);
export default router;
