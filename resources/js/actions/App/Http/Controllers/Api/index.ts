import DesktopFeedController from './DesktopFeedController'
import DesktopOrderStatusController from './DesktopOrderStatusController'
import DesktopDriverController from './DesktopDriverController'
import DesktopDriverOrderController from './DesktopDriverOrderController'
import DesktopDriverUpdateController from './DesktopDriverUpdateController'
import DesktopDeliveryAccountController from './DesktopDeliveryAccountController'
import DeliveryAuthController from './DeliveryAuthController'
import DeliveryOrderController from './DeliveryOrderController'
const Api = {
    DesktopFeedController: Object.assign(DesktopFeedController, DesktopFeedController),
DesktopOrderStatusController: Object.assign(DesktopOrderStatusController, DesktopOrderStatusController),
DesktopDriverController: Object.assign(DesktopDriverController, DesktopDriverController),
DesktopDriverOrderController: Object.assign(DesktopDriverOrderController, DesktopDriverOrderController),
DesktopDriverUpdateController: Object.assign(DesktopDriverUpdateController, DesktopDriverUpdateController),
DesktopDeliveryAccountController: Object.assign(DesktopDeliveryAccountController, DesktopDeliveryAccountController),
DeliveryAuthController: Object.assign(DeliveryAuthController, DeliveryAuthController),
DeliveryOrderController: Object.assign(DeliveryOrderController, DeliveryOrderController),
}

export default Api