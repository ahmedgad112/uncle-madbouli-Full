import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\DesktopDriverController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverController.php:18
 * @route '/api/desktop/drivers/{driverId}'
 */
export const upsert = (args: { driverId: string | number } | [driverId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: upsert.url(args, options),
    method: 'put',
})

upsert.definition = {
    methods: ["put"],
    url: '/api/desktop/drivers/{driverId}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\DesktopDriverController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverController.php:18
 * @route '/api/desktop/drivers/{driverId}'
 */
upsert.url = (args: { driverId: string | number } | [driverId: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return upsert.definition.url
            .replace('{driverId}', parsedArgs.driverId.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\DesktopDriverController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverController.php:18
 * @route '/api/desktop/drivers/{driverId}'
 */
upsert.put = (args: { driverId: string | number } | [driverId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: upsert.url(args, options),
    method: 'put',
})

    /**
* @see \App\Http\Controllers\Api\DesktopDriverController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverController.php:18
 * @route '/api/desktop/drivers/{driverId}'
 */
    const upsertForm = (args: { driverId: string | number } | [driverId: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: upsert.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'PUT',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Api\DesktopDriverController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverController.php:18
 * @route '/api/desktop/drivers/{driverId}'
 */
        upsertForm.put = (args: { driverId: string | number } | [driverId: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: upsert.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'PUT',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    upsert.form = upsertForm
const drivers = {
    upsert: Object.assign(upsert, upsert),
}

export default drivers