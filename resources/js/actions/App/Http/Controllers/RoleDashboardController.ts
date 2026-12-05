import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\RoleDashboardController::__invoke
 * @see app/Http/Controllers/RoleDashboardController.php:15
 * @route '/dashboard'
 */
const RoleDashboardController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RoleDashboardController.url(options),
    method: 'get',
})

RoleDashboardController.definition = {
    methods: ["get","head"],
    url: '/dashboard',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RoleDashboardController::__invoke
 * @see app/Http/Controllers/RoleDashboardController.php:15
 * @route '/dashboard'
 */
RoleDashboardController.url = (options?: RouteQueryOptions) => {
    return RoleDashboardController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RoleDashboardController::__invoke
 * @see app/Http/Controllers/RoleDashboardController.php:15
 * @route '/dashboard'
 */
RoleDashboardController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RoleDashboardController.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\RoleDashboardController::__invoke
 * @see app/Http/Controllers/RoleDashboardController.php:15
 * @route '/dashboard'
 */
RoleDashboardController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RoleDashboardController.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\RoleDashboardController::__invoke
 * @see app/Http/Controllers/RoleDashboardController.php:15
 * @route '/dashboard'
 */
    const RoleDashboardControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: RoleDashboardController.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\RoleDashboardController::__invoke
 * @see app/Http/Controllers/RoleDashboardController.php:15
 * @route '/dashboard'
 */
        RoleDashboardControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: RoleDashboardController.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\RoleDashboardController::__invoke
 * @see app/Http/Controllers/RoleDashboardController.php:15
 * @route '/dashboard'
 */
        RoleDashboardControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: RoleDashboardController.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    RoleDashboardController.form = RoleDashboardControllerForm
export default RoleDashboardController