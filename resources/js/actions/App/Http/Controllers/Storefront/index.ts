import StorefrontController from './StorefrontController'
import CartController from './CartController'
import CheckoutController from './CheckoutController'
const Storefront = {
    StorefrontController: Object.assign(StorefrontController, StorefrontController),
CartController: Object.assign(CartController, CartController),
CheckoutController: Object.assign(CheckoutController, CheckoutController),
}

export default Storefront