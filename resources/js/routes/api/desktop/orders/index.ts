import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\DesktopOrderStatusController::__invoke
 * @see app/Http/Controllers/Api/DesktopOrderStatusController.php:12
 * @route '/api/desktop/orders/{orderNumber}/status'
 */
export const status = (args: { orderNumber: string | number } | [orderNumber: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: status.url(args, options),
    method: 'patch',
})

status.definition = {
    methods: ["patch"],
    url: '/api/desktop/orders/{orderNumber}/status',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Api\DesktopOrderStatusController::__invoke
 * @see app/Http/Controllers/Api/DesktopOrderStatusController.php:12
 * @route '/api/desktop/orders/{orderNumber}/status'
 */
status.url = (args: { orderNumber: string | number } | [orderNumber: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { orderNumber: args }
    }

    
    if (Array.isArray(args)) {
        args = {
                    orderNumber: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        orderNumber: args.orderNumber,
                }

    return status.definition.url
            .replace('{orderNumber}', parsedArgs.orderNumber.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\DesktopOrderStatusController::__invoke
 * @see app/Http/Controllers/Api/DesktopOrderStatusController.php:12
 * @route '/api/desktop/orders/{orderNumber}/status'
 */
status.patch = (args: { orderNumber: string | number } | [orderNumber: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: status.url(args, options),
    method: 'patch',
})

    /**
* @see \App\Http\Controllers\Api\DesktopOrderStatusController::__invoke
 * @see app/Http/Controllers/Api/DesktopOrderStatusController.php:12
 * @route '/api/desktop/orders/{orderNumber}/status'
 */
    const statusForm = (args: { orderNumber: string | number } | [orderNumber: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: status.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'PATCH',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Api\DesktopOrderStatusController::__invoke
 * @see app/Http/Controllers/Api/DesktopOrderStatusController.php:12
 * @route '/api/desktop/orders/{orderNumber}/status'
 */
        statusForm.patch = (args: { orderNumber: string | number } | [orderNumber: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: status.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'PATCH',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    status.form = statusForm
const orders = {
    status: Object.assign(status, status),
}

export default orders