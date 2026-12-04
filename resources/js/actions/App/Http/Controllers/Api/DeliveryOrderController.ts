import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\DeliveryOrderController::index
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:18
 * @route '/api/delivery/orders'
 */
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/api/delivery/orders',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\DeliveryOrderController::index
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:18
 * @route '/api/delivery/orders'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\DeliveryOrderController::index
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:18
 * @route '/api/delivery/orders'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Api\DeliveryOrderController::index
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:18
 * @route '/api/delivery/orders'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Api\DeliveryOrderController::index
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:18
 * @route '/api/delivery/orders'
 */
    const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: index.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Api\DeliveryOrderController::index
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:18
 * @route '/api/delivery/orders'
 */
        indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Api\DeliveryOrderController::index
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:18
 * @route '/api/delivery/orders'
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
/**
* @see \App\Http\Controllers\Api\DeliveryOrderController::show
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:28
 * @route '/api/delivery/orders/{order}'
 */
export const show = (args: { order: number | { id: number } } | [order: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/api/delivery/orders/{order}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\DeliveryOrderController::show
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:28
 * @route '/api/delivery/orders/{order}'
 */
show.url = (args: { order: number | { id: number } } | [order: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { order: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { order: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    order: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        order: typeof args.order === 'object'
                ? args.order.id
                : args.order,
                }

    return show.definition.url
            .replace('{order}', parsedArgs.order.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\DeliveryOrderController::show
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:28
 * @route '/api/delivery/orders/{order}'
 */
show.get = (args: { order: number | { id: number } } | [order: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Api\DeliveryOrderController::show
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:28
 * @route '/api/delivery/orders/{order}'
 */
show.head = (args: { order: number | { id: number } } | [order: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Api\DeliveryOrderController::show
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:28
 * @route '/api/delivery/orders/{order}'
 */
    const showForm = (args: { order: number | { id: number } } | [order: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: show.url(args, options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Api\DeliveryOrderController::show
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:28
 * @route '/api/delivery/orders/{order}'
 */
        showForm.get = (args: { order: number | { id: number } } | [order: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: show.url(args, options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Api\DeliveryOrderController::show
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:28
 * @route '/api/delivery/orders/{order}'
 */
        showForm.head = (args: { order: number | { id: number } } | [order: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: show.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    show.form = showForm
/**
* @see \App\Http\Controllers\Api\DeliveryOrderController::complete
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:40
 * @route '/api/delivery/orders/{order}/complete'
 */
export const complete = (args: { order: number | { id: number } } | [order: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: complete.url(args, options),
    method: 'patch',
})

complete.definition = {
    methods: ["patch"],
    url: '/api/delivery/orders/{order}/complete',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Api\DeliveryOrderController::complete
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:40
 * @route '/api/delivery/orders/{order}/complete'
 */
complete.url = (args: { order: number | { id: number } } | [order: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { order: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { order: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    order: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        order: typeof args.order === 'object'
                ? args.order.id
                : args.order,
                }

    return complete.definition.url
            .replace('{order}', parsedArgs.order.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\DeliveryOrderController::complete
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:40
 * @route '/api/delivery/orders/{order}/complete'
 */
complete.patch = (args: { order: number | { id: number } } | [order: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: complete.url(args, options),
    method: 'patch',
})

    /**
* @see \App\Http\Controllers\Api\DeliveryOrderController::complete
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:40
 * @route '/api/delivery/orders/{order}/complete'
 */
    const completeForm = (args: { order: number | { id: number } } | [order: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: complete.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'PATCH',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Api\DeliveryOrderController::complete
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:40
 * @route '/api/delivery/orders/{order}/complete'
 */
        completeForm.patch = (args: { order: number | { id: number } } | [order: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: complete.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'PATCH',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    complete.form = completeForm
/**
* @see \App\Http\Controllers\Api\DeliveryOrderController::completeDesktopOrder
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:56
 * @route '/api/delivery/pos-orders/{desktopOrder}/complete'
 */
export const completeDesktopOrder = (args: { desktopOrder: number | { id: number } } | [desktopOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: completeDesktopOrder.url(args, options),
    method: 'patch',
})

completeDesktopOrder.definition = {
    methods: ["patch"],
    url: '/api/delivery/pos-orders/{desktopOrder}/complete',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Api\DeliveryOrderController::completeDesktopOrder
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:56
 * @route '/api/delivery/pos-orders/{desktopOrder}/complete'
 */
completeDesktopOrder.url = (args: { desktopOrder: number | { id: number } } | [desktopOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { desktopOrder: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { desktopOrder: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    desktopOrder: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        desktopOrder: typeof args.desktopOrder === 'object'
                ? args.desktopOrder.id
                : args.desktopOrder,
                }

    return completeDesktopOrder.definition.url
            .replace('{desktopOrder}', parsedArgs.desktopOrder.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\DeliveryOrderController::completeDesktopOrder
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:56
 * @route '/api/delivery/pos-orders/{desktopOrder}/complete'
 */
completeDesktopOrder.patch = (args: { desktopOrder: number | { id: number } } | [desktopOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: completeDesktopOrder.url(args, options),
    method: 'patch',
})

    /**
* @see \App\Http\Controllers\Api\DeliveryOrderController::completeDesktopOrder
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:56
 * @route '/api/delivery/pos-orders/{desktopOrder}/complete'
 */
    const completeDesktopOrderForm = (args: { desktopOrder: number | { id: number } } | [desktopOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: completeDesktopOrder.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'PATCH',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Api\DeliveryOrderController::completeDesktopOrder
 * @see app/Http/Controllers/Api/DeliveryOrderController.php:56
 * @route '/api/delivery/pos-orders/{desktopOrder}/complete'
 */
        completeDesktopOrderForm.patch = (args: { desktopOrder: number | { id: number } } | [desktopOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: completeDesktopOrder.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'PATCH',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    completeDesktopOrder.form = completeDesktopOrderForm
const DeliveryOrderController = { index, show, complete, completeDesktopOrder }

export default DeliveryOrderController