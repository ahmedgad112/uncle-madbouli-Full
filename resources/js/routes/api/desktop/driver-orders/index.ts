import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\DesktopDriverOrderController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverOrderController.php:24
 * @route '/api/desktop/driver-orders/{orderRef}'
 */
export const upsert = (args: { orderRef: string | number } | [orderRef: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: upsert.url(args, options),
    method: 'put',
})

upsert.definition = {
    methods: ["put"],
    url: '/api/desktop/driver-orders/{orderRef}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\DesktopDriverOrderController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverOrderController.php:24
 * @route '/api/desktop/driver-orders/{orderRef}'
 */
upsert.url = (args: { orderRef: string | number } | [orderRef: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { orderRef: args }
    }

    
    if (Array.isArray(args)) {
        args = {
                    orderRef: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        orderRef: args.orderRef,
                }

    return upsert.definition.url
            .replace('{orderRef}', parsedArgs.orderRef.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\DesktopDriverOrderController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverOrderController.php:24
 * @route '/api/desktop/driver-orders/{orderRef}'
 */
upsert.put = (args: { orderRef: string | number } | [orderRef: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: upsert.url(args, options),
    method: 'put',
})

    /**
* @see \App\Http\Controllers\Api\DesktopDriverOrderController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverOrderController.php:24
 * @route '/api/desktop/driver-orders/{orderRef}'
 */
    const upsertForm = (args: { orderRef: string | number } | [orderRef: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: upsert.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'PUT',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Api\DesktopDriverOrderController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverOrderController.php:24
 * @route '/api/desktop/driver-orders/{orderRef}'
 */
        upsertForm.put = (args: { orderRef: string | number } | [orderRef: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: upsert.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'PUT',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    upsert.form = upsertForm
const driverOrders = {
    upsert: Object.assign(upsert, upsert),
}

export default driverOrders