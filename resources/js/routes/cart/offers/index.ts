import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Storefront\CartController::destroy
 * @see app/Http/Controllers/Storefront/CartController.php:135
 * @route '/cart/offers/{offer}'
 */
export const destroy = (args: { offer: number | { id: number } } | [offer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/cart/offers/{offer}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Storefront\CartController::destroy
 * @see app/Http/Controllers/Storefront/CartController.php:135
 * @route '/cart/offers/{offer}'
 */
destroy.url = (args: { offer: number | { id: number } } | [offer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { offer: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { offer: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    offer: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        offer: typeof args.offer === 'object'
                ? args.offer.id
                : args.offer,
                }

    return destroy.definition.url
            .replace('{offer}', parsedArgs.offer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\CartController::destroy
 * @see app/Http/Controllers/Storefront/CartController.php:135
 * @route '/cart/offers/{offer}'
 */
destroy.delete = (args: { offer: number | { id: number } } | [offer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

    /**
* @see \App\Http\Controllers\Storefront\CartController::destroy
 * @see app/Http/Controllers/Storefront/CartController.php:135
 * @route '/cart/offers/{offer}'
 */
    const destroyForm = (args: { offer: number | { id: number } } | [offer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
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
 * @see app/Http/Controllers/Storefront/CartController.php:135
 * @route '/cart/offers/{offer}'
 */
        destroyForm.delete = (args: { offer: number | { id: number } } | [offer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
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
 * @see app/Http/Controllers/Storefront/CartController.php:52
 * @route '/cart/offers'
 */
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/cart/offers',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Storefront\CartController::store
 * @see app/Http/Controllers/Storefront/CartController.php:52
 * @route '/cart/offers'
 */
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\CartController::store
 * @see app/Http/Controllers/Storefront/CartController.php:52
 * @route '/cart/offers'
 */
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\Storefront\CartController::store
 * @see app/Http/Controllers/Storefront/CartController.php:52
 * @route '/cart/offers'
 */
    const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: store.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Storefront\CartController::store
 * @see app/Http/Controllers/Storefront/CartController.php:52
 * @route '/cart/offers'
 */
        storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: store.url(options),
            method: 'post',
        })
    
    store.form = storeForm
/**
* @see \App\Http\Controllers\Storefront\CartController::update
 * @see app/Http/Controllers/Storefront/CartController.php:103
 * @route '/cart/offers'
 */
export const update = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(options),
    method: 'patch',
})

update.definition = {
    methods: ["patch"],
    url: '/cart/offers',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Storefront\CartController::update
 * @see app/Http/Controllers/Storefront/CartController.php:103
 * @route '/cart/offers'
 */
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\CartController::update
 * @see app/Http/Controllers/Storefront/CartController.php:103
 * @route '/cart/offers'
 */
update.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(options),
    method: 'patch',
})

    /**
* @see \App\Http\Controllers\Storefront\CartController::update
 * @see app/Http/Controllers/Storefront/CartController.php:103
 * @route '/cart/offers'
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
 * @see app/Http/Controllers/Storefront/CartController.php:103
 * @route '/cart/offers'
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
const offers = {
    destroy: Object.assign(destroy, destroy),
store: Object.assign(store, store),
update: Object.assign(update, update),
}

export default offers