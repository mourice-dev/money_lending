import { listApprovedCompanies, listApprovedProducts } from '../models/catalogModel.js';
import { asyncHandler } from '../utils/asyncHandler.js';
import * as CatalogView from '../views/catalogView.js';

export const companies = asyncHandler(async (req,res)=>res.json(CatalogView.companies(await listApprovedCompanies())));
export const products = asyncHandler(async (req,res)=>res.json(CatalogView.products(await listApprovedProducts(req.query.companyId))));
