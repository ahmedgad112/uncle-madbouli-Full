import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\DesktopDriverUpdateController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverUpdateController.php:15
 * @route '/api/desktop/driver-updates'
 */
const DesktopDriverUpdateController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: DesktopDriverUpdateController.url(options),
    method: 'get',
})

DesktopDriverUpdateController.definition = {
    methods: ["get","head"],
    url: '/api/desktop/driver-updates',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\DesktopDriverUpdateController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverUpdateController.php:15
 * @route '/api/desktop/driver-updates'
 */
DesktopDriverUpdateController.url = (options?: RouteQueryOptions) => {
    return DesktopDriverUpdateController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\DesktopDriverUpdateController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverUpdateController.php:15
 * @route '/api/desktop/driver-updates'
 */
DesktopDriverUpdateController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: DesktopDriverUpdateController.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Api\DesktopDriverUpdateController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverUpdateController.php:15
 * @route '/api/desktop/driver-updates'
 */
DesktopDriverUpdateController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: DesktopDriverUpdateController.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Api\DesktopDriverUpdateController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverUpdateController.php:15
 * @route '/api/desktop/driver-updates'
 */
    const DesktopDriverUpdateControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: DesktopDriverUpdateController.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Api\DesktopDriverUpdateController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverUpdateController.php:15
 * @route '/api/desktop/driver-updates'
 */
        DesktopDriverUpdateControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: DesktopDriverUpdateController.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Api\DesktopDriverUpdateController::__invoke
 * @see app/Http/Controllers/Api/DesktopDriverUpdateController.php:15
 * @route '/api/desktop/driver-updates'
 */
        DesktopDriverUpdateControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: DesktopDriverUpdateController.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    DesktopDriverUpdateController.form = DesktopDriverUpdateControllerForm
export default DesktopDriverUpdateController