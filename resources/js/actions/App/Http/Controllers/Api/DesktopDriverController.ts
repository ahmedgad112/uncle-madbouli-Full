import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\DesktopDriverController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverController.php:20
 * @route '/api/desktop/drivers/{driverId}'
 */
const DesktopDriverController = (args: { driverId: string | number } | [driverId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: DesktopDriverController.url(args, options),
    method: 'put',
})

DesktopDriverController.definition = {
    methods: ["put"],
    url: '/api/desktop/drivers/{driverId}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\DesktopDriverController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverController.php:20
 * @route '/api/desktop/drivers/{driverId}'
 */
DesktopDriverController.url = (args: { driverId: string | number } | [driverId: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { driverId: args }
    }

    
    if (Array.isArray(args)) {
        args = {
                    driverId: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        driverId: args.driverId,
                }

    return DesktopDriverController.definition.url
            .replace('{driverId}', parsedArgs.driverId.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\DesktopDriverController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverController.php:20
 * @route '/api/desktop/drivers/{driverId}'
 */
DesktopDriverController.put = (args: { driverId: string | number } | [driverId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: DesktopDriverController.url(args, options),
    method: 'put',
})

    /**
* @see \App\Http\Controllers\Api\DesktopDriverController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverController.php:20
 * @route '/api/desktop/drivers/{driverId}'
 */
    const DesktopDriverControllerForm = (args: { driverId: string | number } | [driverId: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: DesktopDriverController.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'PUT',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Api\DesktopDriverController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverController.php:20
 * @route '/api/desktop/drivers/{driverId}'
 */
        DesktopDriverControllerForm.put = (args: { driverId: string | number } | [driverId: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: DesktopDriverController.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'PUT',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    DesktopDriverController.form = DesktopDriverControllerForm
export default DesktopDriverController