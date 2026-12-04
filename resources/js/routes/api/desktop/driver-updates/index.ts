import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\DesktopDriverUpdateController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverUpdateController.php:15
 * @route '/api/desktop/driver-updates'
 */
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/api/desktop/driver-updates',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\DesktopDriverUpdateController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverUpdateController.php:15
 * @route '/api/desktop/driver-updates'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\DesktopDriverUpdateController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverUpdateController.php:15
 * @route '/api/desktop/driver-updates'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Api\DesktopDriverUpdateController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverUpdateController.php:15
 * @route '/api/desktop/driver-updates'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Api\DesktopDriverUpdateController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverUpdateController.php:15
 * @route '/api/desktop/driver-updates'
 */
    const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: index.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Api\DesktopDriverUpdateController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverUpdateController.php:15
 * @route '/api/desktop/driver-updates'
 */
        indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Api\DesktopDriverUpdateController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverUpdateController.php:15
 * @route '/api/desktop/driver-updates'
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
const driverUpdates = {
    index: Object.assign(index, index),
}

export default driverUpdates