import { Router } from 'express';
import * as Catalog from '../controllers/catalogController.js';

const router=Router();
router.get('/companies',Catalog.companies);
router.get('/products',Catalog.products);
export default router;
