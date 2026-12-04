import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import ordersB47e5f from './orders'
import posOrders from './pos-orders'
/**
* @see \App\Http\Controllers\DeliveryProfileController::profile
 * @see app/Http/Controllers/DeliveryProfileController.php:20
 * @route '/delivery/profile'
 */
export const profile = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: profile.url(options),
    method: 'get',
})

profile.definition = {
    methods: ["get","head"],
    url: '/delivery/profile',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\DeliveryProfileController::profile
 * @see app/Http/Controllers/DeliveryProfileController.php:20
 * @route '/delivery/profile'
 */
profile.url = (options?: RouteQueryOptions) => {
    return profile.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\DeliveryProfileController::profile
 * @see app/Http/Controllers/DeliveryProfileController.php:20
 * @route '/delivery/profile'
 */
profile.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: profile.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\DeliveryProfileController::profile
 * @see app/Http/Controllers/DeliveryProfileController.php:20
 * @route '/delivery/profile'
 */
profile.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: profile.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\DeliveryProfileController::profile
 * @see app/Http/Controllers/DeliveryProfileController.php:20
 * @route '/delivery/profile'
 */
    const profileForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: profile.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\DeliveryProfileController::profile
 * @see app/Http/Controllers/DeliveryProfileController.php:20
 * @route '/delivery/profile'
 */
        profileForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: profile.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\DeliveryProfileController::profile
 * @see app/Http/Controllers/DeliveryProfileController.php:20
 * @route '/delivery/profile'
 */
        profileForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: profile.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    profile.form = profileForm
/**
* @see \App\Http\Controllers\DeliveryController::orders
 * @see app/Http/Controllers/DeliveryController.php:18
 * @route '/delivery/orders'
 */
export const orders = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: orders.url(options),
    method: 'get',
})

orders.definition = {
    methods: ["get","head"],
    url: '/delivery/orders',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\DeliveryController::orders
 * @see app/Http/Controllers/DeliveryController.php:18
 * @route '/delivery/orders'
 */
orders.url = (options?: RouteQueryOptions) => {
    return orders.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\DeliveryController::orders
 * @see app/Http/Controllers/DeliveryController.php:18
 * @route '/delivery/orders'
 */
orders.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: orders.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\DeliveryController::orders
 * @see app/Http/Controllers/DeliveryController.php:18
 * @route '/delivery/orders'
 */
orders.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: orders.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\DeliveryController::orders
 * @see app/Http/Controllers/DeliveryController.php:18
 * @route '/delivery/orders'
 */
    const ordersForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: orders.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\DeliveryController::orders
 * @see app/Http/Controllers/DeliveryController.php:18
 * @route '/delivery/orders'
 */
        ordersForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: orders.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\DeliveryController::orders
 * @see app/Http/Controllers/DeliveryController.php:18
 * @route '/delivery/orders'
 */
        ordersForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: orders.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    orders.form = ordersForm
const delivery = {
    profile: Object.assign(profile, profile),
orders: Object.assign(orders, ordersB47e5f),
posOrders: Object.assign(posOrders, posOrders),
}

export default delivery