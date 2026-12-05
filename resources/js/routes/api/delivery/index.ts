import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
import orders from './orders'
import posOrders from './pos-orders'
/**
* @see \App\Http\Controllers\Api\DeliveryAuthController::login
 * @see app/Http/Controllers/Api/DeliveryAuthController.php:21
 * @route '/api/delivery/login'
 */
export const login = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: login.url(options),
    method: 'post',
})

login.definition = {
    methods: ["post"],
    url: '/api/delivery/login',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\DeliveryAuthController::login
 * @see app/Http/Controllers/Api/DeliveryAuthController.php:21
 * @route '/api/delivery/login'
 */
login.url = (options?: RouteQueryOptions) => {
    return login.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\DeliveryAuthController::login
 * @see app/Http/Controllers/Api/DeliveryAuthController.php:21
 * @route '/api/delivery/login'
 */
login.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: login.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\Api\DeliveryAuthController::login
 * @see app/Http/Controllers/Api/DeliveryAuthController.php:21
 * @route '/api/delivery/login'
 */
    const loginForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: login.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Api\DeliveryAuthController::login
 * @see app/Http/Controllers/Api/DeliveryAuthController.php:21
 * @route '/api/delivery/login'
 */
        loginForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: login.url(options),
            method: 'post',
        })
    
    login.form = loginForm
/**
* @see \App\Http\Controllers\Api\DeliveryAuthController::logout
 * @see app/Http/Controllers/Api/DeliveryAuthController.php:74
 * @route '/api/delivery/logout'
 */
export const logout = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: logout.url(options),
    method: 'post',
})

logout.definition = {
    methods: ["post"],
    url: '/api/delivery/logout',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\DeliveryAuthController::logout
 * @see app/Http/Controllers/Api/DeliveryAuthController.php:74
 * @route '/api/delivery/logout'
 */
logout.url = (options?: RouteQueryOptions) => {
    return logout.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\DeliveryAuthController::logout
 * @see app/Http/Controllers/Api/DeliveryAuthController.php:74
 * @route '/api/delivery/logout'
 */
logout.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: logout.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\Api\DeliveryAuthController::logout
 * @see app/Http/Controllers/Api/DeliveryAuthController.php:74
 * @route '/api/delivery/logout'
 */
    const logoutForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: logout.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Api\DeliveryAuthController::logout
 * @see app/Http/Controllers/Api/DeliveryAuthController.php:74
 * @route '/api/delivery/logout'
 */
        logoutForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: logout.url(options),
            method: 'post',
        })
    
    logout.form = logoutForm
const delivery = {
    login: Object.assign(login, login),
logout: Object.assign(logout, logout),
orders: Object.assign(orders, orders),
posOrders: Object.assign(posOrders, posOrders),
}

export default delivery