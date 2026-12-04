import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\DeliveryProfileController::showDriver
 * @see app/Http/Controllers/DeliveryProfileController.php:40
 * @route '/admin/users/{driver}/deliveries'
 */
export const showDriver = (args: { driver: number | { id: number } } | [driver: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: showDriver.url(args, options),
    method: 'get',
})

showDriver.definition = {
    methods: ["get","head"],
    url: '/admin/users/{driver}/deliveries',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\DeliveryProfileController::showDriver
 * @see app/Http/Controllers/DeliveryProfileController.php:40
 * @route '/admin/users/{driver}/deliveries'
 */
showDriver.url = (args: { driver: number | { id: number } } | [driver: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { driver: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { driver: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    driver: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        driver: typeof args.driver === 'object'
                ? args.driver.id
                : args.driver,
                }

    return showDriver.definition.url
            .replace('{driver}', parsedArgs.driver.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\DeliveryProfileController::showDriver
 * @see app/Http/Controllers/DeliveryProfileController.php:40
 * @route '/admin/users/{driver}/deliveries'
 */
showDriver.get = (args: { driver: number | { id: number } } | [driver: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: showDriver.url(args, options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\DeliveryProfileController::showDriver
 * @see app/Http/Controllers/DeliveryProfileController.php:40
 * @route '/admin/users/{driver}/deliveries'
 */
showDriver.head = (args: { driver: number | { id: number } } | [driver: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: showDriver.url(args, options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\DeliveryProfileController::showDriver
 * @see app/Http/Controllers/DeliveryProfileController.php:40
 * @route '/admin/users/{driver}/deliveries'
 */
    const showDriverForm = (args: { driver: number | { id: number } } | [driver: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: showDriver.url(args, options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\DeliveryProfileController::showDriver
 * @see app/Http/Controllers/DeliveryProfileController.php:40
 * @route '/admin/users/{driver}/deliveries'
 */
        showDriverForm.get = (args: { driver: number | { id: number } } | [driver: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: showDriver.url(args, options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\DeliveryProfileController::showDriver
 * @see app/Http/Controllers/DeliveryProfileController.php:40
 * @route '/admin/users/{driver}/deliveries'
 */
        showDriverForm.head = (args: { driver: number | { id: number } } | [driver: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: showDriver.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    showDriver.form = showDriverForm
/**
* @see \App\Http\Controllers\DeliveryProfileController::show
 * @see app/Http/Controllers/DeliveryProfileController.php:20
 * @route '/delivery/profile'
 */
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/delivery/profile',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\DeliveryProfileController::show
 * @see app/Http/Controllers/DeliveryProfileController.php:20
 * @route '/delivery/profile'
 */
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\DeliveryProfileController::show
 * @see app/Http/Controllers/DeliveryProfileController.php:20
 * @route '/delivery/profile'
 */
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\DeliveryProfileController::show
 * @see app/Http/Controllers/DeliveryProfileController.php:20
 * @route '/delivery/profile'
 */
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\DeliveryProfileController::show
 * @see app/Http/Controllers/DeliveryProfileController.php:20
 * @route '/delivery/profile'
 */
    const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: show.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\DeliveryProfileController::show
 * @see app/Http/Controllers/DeliveryProfileController.php:20
 * @route '/delivery/profile'
 */
        showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: show.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\DeliveryProfileController::show
 * @see app/Http/Controllers/DeliveryProfileController.php:20
 * @route '/delivery/profile'
 */
        showForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: show.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    show.form = showForm
const DeliveryProfileController = { showDriver, show }

export default DeliveryProfileController