import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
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
* @see \App\Http\Controllers\Storefront\CartController::destroyOffer
 * @see app/Http/Controllers/Storefront/CartController.php:135
 * @route '/cart/offers/{offer}'
 */
export const destroyOffer = (args: { offer: number | { id: number } } | [offer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyOffer.url(args, options),
    method: 'delete',
})

destroyOffer.definition = {
    methods: ["delete"],
    url: '/cart/offers/{offer}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Storefront\CartController::destroyOffer
 * @see app/Http/Controllers/Storefront/CartController.php:135
 * @route '/cart/offers/{offer}'
 */
destroyOffer.url = (args: { offer: number | { id: number } } | [offer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return destroyOffer.definition.url
            .replace('{offer}', parsedArgs.offer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\CartController::destroyOffer
 * @see app/Http/Controllers/Storefront/CartController.php:135
 * @route '/cart/offers/{offer}'
 */
destroyOffer.delete = (args: { offer: number | { id: number } } | [offer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyOffer.url(args, options),
    method: 'delete',
})

    /**
* @see \App\Http\Controllers\Storefront\CartController::destroyOffer
 * @see app/Http/Controllers/Storefront/CartController.php:135
 * @route '/cart/offers/{offer}'
 */
    const destroyOfferForm = (args: { offer: number | { id: number } } | [offer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: destroyOffer.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'DELETE',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Storefront\CartController::destroyOffer
 * @see app/Http/Controllers/Storefront/CartController.php:135
 * @route '/cart/offers/{offer}'
 */
        destroyOfferForm.delete = (args: { offer: number | { id: number } } | [offer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: destroyOffer.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'DELETE',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    destroyOffer.form = destroyOfferForm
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
* @see \App\Http\Controllers\Storefront\CartController::storeOffer
 * @see app/Http/Controllers/Storefront/CartController.php:52
 * @route '/cart/offers'
 */
export const storeOffer = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeOffer.url(options),
    method: 'post',
})

storeOffer.definition = {
    methods: ["post"],
    url: '/cart/offers',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Storefront\CartController::storeOffer
 * @see app/Http/Controllers/Storefront/CartController.php:52
 * @route '/cart/offers'
 */
storeOffer.url = (options?: RouteQueryOptions) => {
    return storeOffer.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\CartController::storeOffer
 * @see app/Http/Controllers/Storefront/CartController.php:52
 * @route '/cart/offers'
 */
storeOffer.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeOffer.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\Storefront\CartController::storeOffer
 * @see app/Http/Controllers/Storefront/CartController.php:52
 * @route '/cart/offers'
 */
    const storeOfferForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: storeOffer.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Storefront\CartController::storeOffer
 * @see app/Http/Controllers/Storefront/CartController.php:52
 * @route '/cart/offers'
 */
        storeOfferForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: storeOffer.url(options),
            method: 'post',
        })
    
    storeOffer.form = storeOfferForm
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
/**
* @see \App\Http\Controllers\Storefront\CartController::updateOffer
 * @see app/Http/Controllers/Storefront/CartController.php:103
 * @route '/cart/offers'
 */
export const updateOffer = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: updateOffer.url(options),
    method: 'patch',
})

updateOffer.definition = {
    methods: ["patch"],
    url: '/cart/offers',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Storefront\CartController::updateOffer
 * @see app/Http/Controllers/Storefront/CartController.php:103
 * @route '/cart/offers'
 */
updateOffer.url = (options?: RouteQueryOptions) => {
    return updateOffer.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\CartController::updateOffer
 * @see app/Http/Controllers/Storefront/CartController.php:103
 * @route '/cart/offers'
 */
updateOffer.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: updateOffer.url(options),
    method: 'patch',
})

    /**
* @see \App\Http\Controllers\Storefront\CartController::updateOffer
 * @see app/Http/Controllers/Storefront/CartController.php:103
 * @route '/cart/offers'
 */
    const updateOfferForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: updateOffer.url({
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'PATCH',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Storefront\CartController::updateOffer
 * @see app/Http/Controllers/Storefront/CartController.php:103
 * @route '/cart/offers'
 */
        updateOfferForm.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: updateOffer.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'PATCH',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    updateOffer.form = updateOfferForm
const CartController = { show, destroyOffer, destroy, store, storeOffer, update, updateOffer }

export default CartController