import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
import orders from './orders'
import drivers from './drivers'
import driverOrders from './driver-orders'
import driverUpdates from './driver-updates'
import deliveryAccounts from './delivery-accounts'
/**
* @see \App\Http\Controllers\Api\DesktopFeedController::__invoke
 * @see app/Http/Controllers/Api/DesktopFeedController.php:12
 * @route '/api/desktop/feed'
 */
export const feed = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: feed.url(options),
    method: 'get',
})

feed.definition = {
    methods: ["get","head"],
    url: '/api/desktop/feed',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\DesktopFeedController::__invoke
 * @see app/Http/Controllers/Api/DesktopFeedController.php:12
 * @route '/api/desktop/feed'
 */
feed.url = (options?: RouteQueryOptions) => {
    return feed.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\DesktopFeedController::__invoke
 * @see app/Http/Controllers/Api/DesktopFeedController.php:12
 * @route '/api/desktop/feed'
 */
feed.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: feed.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Api\DesktopFeedController::__invoke
 * @see app/Http/Controllers/Api/DesktopFeedController.php:12
 * @route '/api/desktop/feed'
 */
feed.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: feed.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Api\DesktopFeedController::__invoke
 * @see app/Http/Controllers/Api/DesktopFeedController.php:12
 * @route '/api/desktop/feed'
 */
    const feedForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: feed.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Api\DesktopFeedController::__invoke
 * @see app/Http/Controllers/Api/DesktopFeedController.php:12
 * @route '/api/desktop/feed'
 */
        feedForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: feed.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Api\DesktopFeedController::__invoke
 * @see app/Http/Controllers/Api/DesktopFeedController.php:12
 * @route '/api/desktop/feed'
 */
        feedForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: feed.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    feed.form = feedForm
const desktop = {
    feed: Object.assign(feed, feed),
orders: Object.assign(orders, orders),
drivers: Object.assign(drivers, drivers),
driverOrders: Object.assign(driverOrders, driverOrders),
driverUpdates: Object.assign(driverUpdates, driverUpdates),
deliveryAccounts: Object.assign(deliveryAccounts, deliveryAccounts),
}

export default desktop