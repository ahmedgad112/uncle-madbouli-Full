import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\DesktopFeedController::__invoke
 * @see app/Http/Controllers/Api/DesktopFeedController.php:12
 * @route '/api/desktop/feed'
 */
const DesktopFeedController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: DesktopFeedController.url(options),
    method: 'get',
})

DesktopFeedController.definition = {
    methods: ["get","head"],
    url: '/api/desktop/feed',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\DesktopFeedController::__invoke
 * @see app/Http/Controllers/Api/DesktopFeedController.php:12
 * @route '/api/desktop/feed'
 */
DesktopFeedController.url = (options?: RouteQueryOptions) => {
    return DesktopFeedController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\DesktopFeedController::__invoke
 * @see app/Http/Controllers/Api/DesktopFeedController.php:12
 * @route '/api/desktop/feed'
 */
DesktopFeedController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: DesktopFeedController.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Api\DesktopFeedController::__invoke
 * @see app/Http/Controllers/Api/DesktopFeedController.php:12
 * @route '/api/desktop/feed'
 */
DesktopFeedController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: DesktopFeedController.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Api\DesktopFeedController::__invoke
 * @see app/Http/Controllers/Api/DesktopFeedController.php:12
 * @route '/api/desktop/feed'
 */
    const DesktopFeedControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: DesktopFeedController.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Api\DesktopFeedController::__invoke
 * @see app/Http/Controllers/Api/DesktopFeedController.php:12
 * @route '/api/desktop/feed'
 */
        DesktopFeedControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: DesktopFeedController.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Api\DesktopFeedController::__invoke
 * @see app/Http/Controllers/Api/DesktopFeedController.php:12
 * @route '/api/desktop/feed'
 */
        DesktopFeedControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: DesktopFeedController.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    DesktopFeedController.form = DesktopFeedControllerForm
export default DesktopFeedController