import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
import offers from './offers'
/**
* @see \App\Http\Controllers\Storefront\CartController::show
 * @see app/Http/Controllers/Storefront/CartController.php:18
 * @route '/cart'
 */
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/cart',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Storefront\CartController::show
 * @see app/Http/Controllers/Storefront/CartController.php:18
 * @route '/cart'
 */
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\CartController::show
 * @see app/Http/Controllers/Storefront/CartController.php:18
 * @route '/cart'
 */
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Storefront\CartController::show
 * @see app/Http/Controllers/Storefront/CartController.php:18
 * @route '/cart'
 */
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Storefront\CartController::show
 * @see app/Http/Controllers/Storefront/CartController.php:18
 * @route '/cart'
 */
    const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: show.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Storefront\CartController::show
 * @see app/Http/Controllers/Storefront/CartController.php:18
 * @route '/cart'
 */
        showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: show.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Storefront\CartController::show
 * @see app/Http/Controllers/Storefront/CartController.php:18
 * @route '/cart'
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
/**
* @see \App\Http\Controllers\Storefront\CartController::destroy
 * @see app/Http/Controllers/Storefront/CartController.php:123
 * @route '/cart/{lineKey}'
 */
export const destroy = (args: { lineKey: string | number } | [lineKey: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/cart/{lineKey}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Storefront\CartController::destroy
 * @see app/Http/Controllers/Storefront/CartController.php:123
 * @route '/cart/{lineKey}'
 */
destroy.url = (args: { lineKey: string | number } | [lineKey: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { lineKey: args }
    }

    
    if (Array.isArray(args)) {
        args = {
                    lineKey: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        lineKey: args.lineKey,
                }

    return destroy.definition.url
            .replace('{lineKey}', parsedArgs.lineKey.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\CartController::destroy
 * @see app/Http/Controllers/Storefront/CartController.php:123
 * @route '/cart/{lineKey}'
 */
destroy.delete = (args: { lineKey: string | number } | [lineKey: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

    /**
* @see \App\Http\Controllers\Storefront\CartController::destroy
 * @see app/Http/Controllers/Storefront/CartController.php:123
 * @route '/cart/{lineKey}'
 */
    const destroyForm = (args: { lineKey: string | number } | [lineKey: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: destroy.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'DELETE',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Storefront\CartController::destroy
 * @see app/Http/Controllers/Storefront/CartController.php:123
 * @route '/cart/{lineKey}'
 */
        destroyForm.delete = (args: { lineKey: string | number } | [lineKey: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: destroy.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'DELETE',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    destroy.form = destroyForm
/**
* @see \App\Http\Controllers\Storefront\CartController::store
 * @see app/Http/Controllers/Storefront/CartController.php:25
 * @route '/cart'
 */
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/cart',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Storefront\CartController::store
 * @see app/Http/Controllers/Storefront/CartController.php:25
 * @route '/cart'
 */
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\CartController::store
 * @see app/Http/Controllers/Storefront/CartController.php:25
 * @route '/cart'
 */
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\Storefront\CartController::store
 * @see app/Http/Controllers/Storefront/CartController.php:25
 * @route '/cart'
 */
    const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: store.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Storefront\CartController::store
 * @see app/Http/Controllers/Storefront/CartController.php:25
 * @route '/cart'
 */
        storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: store.url(options),
            method: 'post',
        })
    
    store.form = storeForm
/**
* @see \App\Http\Controllers\Storefront\CartController::update
 * @see app/Http/Controllers/Storefront/CartController.php:76
 * @route '/cart'
 */
export const update = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(options),
    method: 'patch',
})

update.definition = {
    methods: ["patch"],
    url: '/cart',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Storefront\CartController::update
 * @see app/Http/Controllers/Storefront/CartController.php:76
 * @route '/cart'
 */
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\CartController::update
 * @see app/Http/Controllers/Storefront/CartController.php:76
 * @route '/cart'
 */
update.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(options),
    method: 'patch',
})

    /**
* @see \App\Http\Controllers\Storefront\CartController::update
 * @see app/Http/Controllers/Storefront/CartController.php:76
 * @route '/cart'
 */
    const updateForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: update.url({
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'PATCH',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Storefront\CartController::update
 * @see app/Http/Controllers/Storefront/CartController.php:76
 * @route '/cart'
 */
        updateForm.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: update.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'PATCH',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    update.form = updateForm
const cart = {
    show: Object.assign(show, show),
offers: Object.assign(offers, offers),
destroy: Object.assign(destroy, destroy),
store: Object.assign(store, store),
update: Object.assign(update, update),
}

export default cart