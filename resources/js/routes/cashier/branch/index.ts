import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\CashierController::select
 * @see app/Http/Controllers/CashierController.php:55
 * @route '/cashier/branch'
 */
export const select = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: select.url(options),
    method: 'post',
})

select.definition = {
    methods: ["post"],
    url: '/cashier/branch',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CashierController::select
 * @see app/Http/Controllers/CashierController.php:55
 * @route '/cashier/branch'
 */
select.url = (options?: RouteQueryOptions) => {
    return select.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CashierController::select
 * @see app/Http/Controllers/CashierController.php:55
 * @route '/cashier/branch'
 */
select.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: select.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\CashierController::select
 * @see app/Http/Controllers/CashierController.php:55
 * @route '/cashier/branch'
 */
    const selectForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: select.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\CashierController::select
 * @see app/Http/Controllers/CashierController.php:55
 * @route '/cashier/branch'
 */
        selectForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: select.url(options),
            method: 'post',
        })
    
    select.form = selectForm
/**
* @see \App\Http\Controllers\CashierController::clear
 * @see app/Http/Controllers/CashierController.php:67
 * @route '/cashier/branch'
 */
export const clear = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: clear.url(options),
    method: 'delete',
})

clear.definition = {
    methods: ["delete"],
    url: '/cashier/branch',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\CashierController::clear
 * @see app/Http/Controllers/CashierController.php:67
 * @route '/cashier/branch'
 */
clear.url = (options?: RouteQueryOptions) => {
    return clear.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CashierController::clear
 * @see app/Http/Controllers/CashierController.php:67
 * @route '/cashier/branch'
 */
clear.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: clear.url(options),
    method: 'delete',
})

    /**
* @see \App\Http\Controllers\CashierController::clear
 * @see app/Http/Controllers/CashierController.php:67
 * @route '/cashier/branch'
 */
    const clearForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: clear.url({
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'DELETE',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\CashierController::clear
 * @see app/Http/Controllers/CashierController.php:67
 * @route '/cashier/branch'
 */
        clearForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: clear.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'DELETE',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    clear.form = clearForm
const branch = {
    select: Object.assign(select, select),
clear: Object.assign(clear, clear),
}

export default branch