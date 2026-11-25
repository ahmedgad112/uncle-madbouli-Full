import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\DesktopOrderStatusController::__invoke
 * @see app/Http/Controllers/Api/DesktopOrderStatusController.php:12
 * @route '/api/desktop/orders/{orderNumber}/status'
 */
const DesktopOrderStatusController = (args: { orderNumber: string | number } | [orderNumber: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: DesktopOrderStatusController.url(args, options),
    method: 'patch',
})

DesktopOrderStatusController.definition = {
    methods: ["patch"],
    url: '/api/desktop/orders/{orderNumber}/status',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Api\DesktopOrderStatusController::__invoke
 * @see app/Http/Controllers/Api/DesktopOrderStatusController.php:12
 * @route '/api/desktop/orders/{orderNumber}/status'
 */
DesktopOrderStatusController.url = (args: { orderNumber: string | number } | [orderNumber: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return DesktopOrderStatusController.definition.url
            .replace('{orderNumber}', parsedArgs.orderNumber.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\DesktopOrderStatusController::__invoke
 * @see app/Http/Controllers/Api/DesktopOrderStatusController.php:12
 * @route '/api/desktop/orders/{orderNumber}/status'
 */
DesktopOrderStatusController.patch = (args: { orderNumber: string | number } | [orderNumber: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: DesktopOrderStatusController.url(args, options),
    method: 'patch',
})

    /**
* @see \App\Http\Controllers\Api\DesktopOrderStatusController::__invoke
 * @see app/Http/Controllers/Api/DesktopOrderStatusController.php:12
 * @route '/api/desktop/orders/{orderNumber}/status'
 */
    const DesktopOrderStatusControllerForm = (args: { orderNumber: string | number } | [orderNumber: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: DesktopOrderStatusController.url(args, {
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
        DesktopOrderStatusControllerForm.patch = (args: { orderNumber: string | number } | [orderNumber: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: DesktopOrderStatusController.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'PATCH',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    DesktopOrderStatusController.form = DesktopOrderStatusControllerForm
export default DesktopOrderStatusController