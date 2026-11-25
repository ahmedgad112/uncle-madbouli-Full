import Api from './Api'
import Storefront from './Storefront'
import Auth from './Auth'
import Customer from './Customer'
import Admin from './Admin'
import CallCenterController from './CallCenterController'
import CashierController from './CashierController'
import OrderDispatchController from './OrderDispatchController'
import Settings from './Settings'
const Controllers = {
    Api: Object.assign(Api, Api),
Storefront: Object.assign(Storefront, Storefront),
Auth: Object.assign(Auth, Auth),
Customer: Object.assign(Customer, Customer),
Admin: Object.assign(Admin, Admin),
CallCenterController: Object.assign(CallCenterController, CallCenterController),
CashierController: Object.assign(CashierController, CashierController),
OrderDispatchController: Object.assign(OrderDispatchController, OrderDispatchController),
Settings: Object.assign(Settings, Settings),
}

export default Controllers