import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\DeliveryOrderController::complete
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:56
 * @route '/api/delivery/pos-orders/{desktopOrder}/complete'
 */
export const complete = (args: { desktopOrder: number | { id: number } } | [desktopOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: complete.url(args, options),
    method: 'patch',
})

complete.definition = {
    methods: ["patch"],
    url: '/api/delivery/pos-orders/{desktopOrder}/complete',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Api\DeliveryOrderController::complete
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:56
 * @route '/api/delivery/pos-orders/{desktopOrder}/complete'
 */
complete.url = (args: { desktopOrder: number | { id: number } } | [desktopOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { desktopOrder: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { desktopOrder: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    desktopOrder: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        desktopOrder: typeof args.desktopOrder === 'object'
                ? args.desktopOrder.id
                : args.desktopOrder,
                }

    return complete.definition.url
            .replace('{desktopOrder}', parsedArgs.desktopOrder.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\DeliveryOrderController::complete
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:56
 * @route '/api/delivery/pos-orders/{desktopOrder}/complete'
 */
complete.patch = (args: { desktopOrder: number | { id: number } } | [desktopOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: complete.url(args, options),
    method: 'patch',
})

    /**
* @see \App\Http\Controllers\Api\DeliveryOrderController::complete
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:56
 * @route '/api/delivery/pos-orders/{desktopOrder}/complete'
 */
    const completeForm = (args: { desktopOrder: number | { id: number } } | [desktopOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: complete.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'PATCH',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Api\DeliveryOrderController::complete
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:56
 * @route '/api/delivery/pos-orders/{desktopOrder}/complete'
 */
        completeForm.patch = (args: { desktopOrder: number | { id: number } } | [desktopOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: complete.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'PATCH',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    complete.form = completeForm
const posOrders = {
    complete: Object.assign(complete, complete),
}

export default posOrders