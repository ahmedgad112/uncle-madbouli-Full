import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Storefront\CheckoutController::apply
 * @see app/Http/Controllers/Storefront/CheckoutController.php:72
 * @route '/checkout/discount'
 */
export const apply = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: apply.url(options),
    method: 'post',
})

apply.definition = {
    methods: ["post"],
    url: '/checkout/discount',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Storefront\CheckoutController::apply
 * @see app/Http/Controllers/Storefront/CheckoutController.php:72
 * @route '/checkout/discount'
 */
apply.url = (options?: RouteQueryOptions) => {
    return apply.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\CheckoutController::apply
 * @see app/Http/Controllers/Storefront/CheckoutController.php:72
 * @route '/checkout/discount'
 */
apply.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: apply.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\Storefront\CheckoutController::apply
 * @see app/Http/Controllers/Storefront/CheckoutController.php:72
 * @route '/checkout/discount'
 */
    const applyForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: apply.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Storefront\CheckoutController::apply
 * @see app/Http/Controllers/Storefront/CheckoutController.php:72
 * @route '/checkout/discount'
 */
        applyForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: apply.url(options),
            method: 'post',
        })
    
    apply.form = applyForm
/**
* @see \App\Http\Controllers\Storefront\CheckoutController::remove
 * @see app/Http/Controllers/Storefront/CheckoutController.php:104
 * @route '/checkout/discount'
 */
export const remove = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: remove.url(options),
    method: 'delete',
})

remove.definition = {
    methods: ["delete"],
    url: '/checkout/discount',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Storefront\CheckoutController::remove
 * @see app/Http/Controllers/Storefront/CheckoutController.php:104
 * @route '/checkout/discount'
 */
remove.url = (options?: RouteQueryOptions) => {
    return remove.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\CheckoutController::remove
 * @see app/Http/Controllers/Storefront/CheckoutController.php:104
 * @route '/checkout/discount'
 */
remove.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: remove.url(options),
    method: 'delete',
})

    /**
* @see \App\Http\Controllers\Storefront\CheckoutController::remove
 * @see app/Http/Controllers/Storefront/CheckoutController.php:104
 * @route '/checkout/discount'
 */
    const removeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: remove.url({
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'DELETE',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Storefront\CheckoutController::remove
 * @see app/Http/Controllers/Storefront/CheckoutController.php:104
 * @route '/checkout/discount'
 */
        removeForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: remove.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'DELETE',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    remove.form = removeForm
const discount = {
    apply: Object.assign(apply, apply),
remove: Object.assign(remove, remove),
}

export default discount