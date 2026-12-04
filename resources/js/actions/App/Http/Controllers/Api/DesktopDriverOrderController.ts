import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\DesktopDriverOrderController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverOrderController.php:24
 * @route '/api/desktop/driver-orders/{orderRef}'
 */
const DesktopDriverOrderController = (args: { orderRef: string | number } | [orderRef: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: DesktopDriverOrderController.url(args, options),
    method: 'put',
})

DesktopDriverOrderController.definition = {
    methods: ["put"],
    url: '/api/desktop/driver-orders/{orderRef}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\DesktopDriverOrderController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverOrderController.php:24
 * @route '/api/desktop/driver-orders/{orderRef}'
 */
DesktopDriverOrderController.url = (args: { orderRef: string | number } | [orderRef: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return DesktopDriverOrderController.definition.url
            .replace('{orderRef}', parsedArgs.orderRef.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\DesktopDriverOrderController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverOrderController.php:24
 * @route '/api/desktop/driver-orders/{orderRef}'
 */
DesktopDriverOrderController.put = (args: { orderRef: string | number } | [orderRef: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: DesktopDriverOrderController.url(args, options),
    method: 'put',
})

    /**
* @see \App\Http\Controllers\Api\DesktopDriverOrderController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverOrderController.php:24
 * @route '/api/desktop/driver-orders/{orderRef}'
 */
    const DesktopDriverOrderControllerForm = (args: { orderRef: string | number } | [orderRef: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: DesktopDriverOrderController.url(args, {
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
        DesktopDriverOrderControllerForm.put = (args: { orderRef: string | number } | [orderRef: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: DesktopDriverOrderController.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'PUT',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    DesktopDriverOrderController.form = DesktopDriverOrderControllerForm
export default DesktopDriverOrderController