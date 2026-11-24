import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\CallCenterController::store
 * @see app/Http/Controllers/CallCenterController.php:70
 * @route '/call-center/orders'
 */
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/call-center/orders',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CallCenterController::store
 * @see app/Http/Controllers/CallCenterController.php:70
 * @route '/call-center/orders'
 */
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CallCenterController::store
 * @see app/Http/Controllers/CallCenterController.php:70
 * @route '/call-center/orders'
 */
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\CallCenterController::store
 * @see app/Http/Controllers/CallCenterController.php:70
 * @route '/call-center/orders'
 */
    const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: store.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\CallCenterController::store
 * @see app/Http/Controllers/CallCenterController.php:70
 * @route '/call-center/orders'
 */
        storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: store.url(options),
            method: 'post',
        })
    
    store.form = storeForm
const orders = {
    store: Object.assign(store, store),
}

export default orders