import Api from './Api'
import Storefront from './Storefront'
import Auth from './Auth'
import Customer from './Customer'
import Admin from './Admin'
import DeliveryProfileController from './DeliveryProfileController'
import CallCenterController from './CallCenterController'
import CashierController from './CashierController'
import DeliveryController from './DeliveryController'
import OrderDispatchController from './OrderDispatchController'
import RoleDashboardController from './RoleDashboardController'
import Settings from './Settings'
const Controllers = {
    Api: Object.assign(Api, Api),
Storefront: Object.assign(Storefront, Storefront),
Auth: Object.assign(Auth, Auth),
Customer: Object.assign(Customer, Customer),
Admin: Object.assign(Admin, Admin),
DeliveryProfileController: Object.assign(DeliveryProfileController, DeliveryProfileController),
CallCenterController: Object.assign(CallCenterController, CallCenterController),
CashierController: Object.assign(CashierController, CashierController),
DeliveryController: Object.assign(DeliveryController, DeliveryController),
OrderDispatchController: Object.assign(OrderDispatchController, OrderDispatchController),
RoleDashboardController: Object.assign(RoleDashboardController, RoleDashboardController),
Settings: Object.assign(Settings, Settings),
}

export default Controllers