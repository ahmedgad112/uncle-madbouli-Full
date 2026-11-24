import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import customers from './customers'
import orders from './orders'
/**
* @see \App\Http\Controllers\CallCenterController::index
 * @see app/Http/Controllers/CallCenterController.php:25
 * @route '/call-center'
 */
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/call-center',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\CallCenterController::index
 * @see app/Http/Controllers/CallCenterController.php:25
 * @route '/call-center'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CallCenterController::index
 * @see app/Http/Controllers/CallCenterController.php:25
 * @route '/call-center'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\CallCenterController::index
 * @see app/Http/Controllers/CallCenterController.php:25
 * @route '/call-center'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\CallCenterController::index
 * @see app/Http/Controllers/CallCenterController.php:25
 * @route '/call-center'
 */
    const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: index.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\CallCenterController::index
 * @see app/Http/Controllers/CallCenterController.php:25
 * @route '/call-center'
 */
        indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\CallCenterController::index
 * @see app/Http/Controllers/CallCenterController.php:25
 * @route '/call-center'
 */
        indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    index.form = indexForm
const callCenter = {
    index: Object.assign(index, index),
customers: Object.assign(customers, customers),
orders: Object.assign(orders, orders),
}

export default callCenter