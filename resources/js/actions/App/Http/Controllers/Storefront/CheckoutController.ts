import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Storefront\CheckoutController::show
 * @see app/Http/Controllers/Storefront/CheckoutController.php:41
 * @route '/checkout'
 */
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/checkout',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Storefront\CheckoutController::show
 * @see app/Http/Controllers/Storefront/CheckoutController.php:41
 * @route '/checkout'
 */
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\CheckoutController::show
 * @see app/Http/Controllers/Storefront/CheckoutController.php:41
 * @route '/checkout'
 */
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Storefront\CheckoutController::show
 * @see app/Http/Controllers/Storefront/CheckoutController.php:41
 * @route '/checkout'
 */
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Storefront\CheckoutController::show
 * @see app/Http/Controllers/Storefront/CheckoutController.php:41
 * @route '/checkout'
 */
    const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: show.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Storefront\CheckoutController::show
 * @see app/Http/Controllers/Storefront/CheckoutController.php:41
 * @route '/checkout'
 */
        showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: show.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Storefront\CheckoutController::show
 * @see app/Http/Controllers/Storefront/CheckoutController.php:41
 * @route '/checkout'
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
* @see \App\Http\Controllers\Storefront\CheckoutController::applyDiscount
 * @see app/Http/Controllers/Storefront/CheckoutController.php:81
 * @route '/checkout/discount'
 */
export const applyDiscount = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: applyDiscount.url(options),
    method: 'post',
})

applyDiscount.definition = {
    methods: ["post"],
    url: '/checkout/discount',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Storefront\CheckoutController::applyDiscount
 * @see app/Http/Controllers/Storefront/CheckoutController.php:81
 * @route '/checkout/discount'
 */
applyDiscount.url = (options?: RouteQueryOptions) => {
    return applyDiscount.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\CheckoutController::applyDiscount
 * @see app/Http/Controllers/Storefront/CheckoutController.php:81
 * @route '/checkout/discount'
 */
applyDiscount.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: applyDiscount.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\Storefront\CheckoutController::applyDiscount
 * @see app/Http/Controllers/Storefront/CheckoutController.php:81
 * @route '/checkout/discount'
 */
    const applyDiscountForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: applyDiscount.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Storefront\CheckoutController::applyDiscount
 * @see app/Http/Controllers/Storefront/CheckoutController.php:81
 * @route '/checkout/discount'
 */
        applyDiscountForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: applyDiscount.url(options),
            method: 'post',
        })
    
    applyDiscount.form = applyDiscountForm
/**
* @see \App\Http\Controllers\Storefront\CheckoutController::removeDiscount
 * @see app/Http/Controllers/Storefront/CheckoutController.php:113
 * @route '/checkout/discount'
 */
export const removeDiscount = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: removeDiscount.url(options),
    method: 'delete',
})

removeDiscount.definition = {
    methods: ["delete"],
    url: '/checkout/discount',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Storefront\CheckoutController::removeDiscount
 * @see app/Http/Controllers/Storefront/CheckoutController.php:113
 * @route '/checkout/discount'
 */
removeDiscount.url = (options?: RouteQueryOptions) => {
    return removeDiscount.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\CheckoutController::removeDiscount
 * @see app/Http/Controllers/Storefront/CheckoutController.php:113
 * @route '/checkout/discount'
 */
removeDiscount.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: removeDiscount.url(options),
    method: 'delete',
})

    /**
* @see \App\Http\Controllers\Storefront\CheckoutController::removeDiscount
 * @see app/Http/Controllers/Storefront/CheckoutController.php:113
 * @route '/checkout/discount'
 */
    const removeDiscountForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: removeDiscount.url({
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'DELETE',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Storefront\CheckoutController::removeDiscount
 * @see app/Http/Controllers/Storefront/CheckoutController.php:113
 * @route '/checkout/discount'
 */
        removeDiscountForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: removeDiscount.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'DELETE',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    removeDiscount.form = removeDiscountForm
/**
* @see \App\Http\Controllers\Storefront\CheckoutController::store
 * @see app/Http/Controllers/Storefront/CheckoutController.php:127
 * @route '/checkout'
 */
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/checkout',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Storefront\CheckoutController::store
 * @see app/Http/Controllers/Storefront/CheckoutController.php:127
 * @route '/checkout'
 */
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\CheckoutController::store
 * @see app/Http/Controllers/Storefront/CheckoutController.php:127
 * @route '/checkout'
 */
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\Storefront\CheckoutController::store
 * @see app/Http/Controllers/Storefront/CheckoutController.php:127
 * @route '/checkout'
 */
    const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: store.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Storefront\CheckoutController::store
 * @see app/Http/Controllers/Storefront/CheckoutController.php:127
 * @route '/checkout'
 */
        storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: store.url(options),
            method: 'post',
        })
    
    store.form = storeForm
const CheckoutController = { show, applyDiscount, removeDiscount, store }

export default CheckoutController