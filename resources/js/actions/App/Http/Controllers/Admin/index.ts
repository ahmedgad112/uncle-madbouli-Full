import DashboardController from './DashboardController'
import ProductController from './ProductController'
import AddonController from './AddonController'
import CategoryController from './CategoryController'
import BranchController from './BranchController'
import CodeController from './CodeController'
import OfferController from './OfferController'
import OrderController from './OrderController'
import ReportController from './ReportController'
import CustomerController from './CustomerController'
import UserController from './UserController'
import PermissionController from './PermissionController'
import ActivityLogController from './ActivityLogController'
import ShopSettingController from './ShopSettingController'
import GovernorateController from './GovernorateController'
const Admin = {
    DashboardController: Object.assign(DashboardController, DashboardController),
ProductController: Object.assign(ProductController, ProductController),
AddonController: Object.assign(AddonController, AddonController),
CategoryController: Object.assign(CategoryController, CategoryController),
BranchController: Object.assign(BranchController, BranchController),
CodeController: Object.assign(CodeController, CodeController),
OfferController: Object.assign(OfferController, OfferController),
OrderController: Object.assign(OrderController, OrderController),
ReportController: Object.assign(ReportController, ReportController),
CustomerController: Object.assign(CustomerController, CustomerController),
UserController: Object.assign(UserController, UserController),
PermissionController: Object.assign(PermissionController, PermissionController),
ActivityLogController: Object.assign(ActivityLogController, ActivityLogController),
ShopSettingController: Object.assign(ShopSettingController, ShopSettingController),
GovernorateController: Object.assign(GovernorateController, GovernorateController),
}

export default Admin