import AuthController from './AuthController'
import GoogleAuthController from './GoogleAuthController'
import ProfileController from './ProfileController'
import OrderController from './OrderController'
import ProductReviewController from './ProductReviewController'
const Customer = {
    AuthController: Object.assign(AuthController, AuthController),
GoogleAuthController: Object.assign(GoogleAuthController, GoogleAuthController),
ProfileController: Object.assign(ProfileController, ProfileController),
OrderController: Object.assign(OrderController, OrderController),
ProductReviewController: Object.assign(ProductReviewController, ProductReviewController),
}

export default Customer