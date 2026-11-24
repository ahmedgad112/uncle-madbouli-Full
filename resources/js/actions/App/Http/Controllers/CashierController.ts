import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\CashierController::index
 * @see app/Http/Controllers/CashierController.php:22
 * @route '/cashier/orders'
 */
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/cashier/orders',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\CashierController::index
 * @see app/Http/Controllers/CashierController.php:22
 * @route '/cashier/orders'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CashierController::index
 * @see app/Http/Controllers/CashierController.php:22
 * @route '/cashier/orders'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\CashierController::index
 * @see app/Http/Controllers/CashierController.php:22
 * @route '/cashier/orders'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\CashierController::index
 * @see app/Http/Controllers/CashierController.php:22
 * @route '/cashier/orders'
 */
    const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: index.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\CashierController::index
 * @see app/Http/Controllers/CashierController.php:22
 * @route '/cashier/orders'
 */
        indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\CashierController::index
 * @see app/Http/Controllers/CashierController.php:22
 * @route '/cashier/orders'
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
* @see \App\Http\Controllers\CashierController::selectBranch
 * @see app/Http/Controllers/CashierController.php:55
 * @route '/cashier/branch'
 */
export const selectBranch = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: selectBranch.url(options),
    method: 'post',
})

selectBranch.definition = {
    methods: ["post"],
    url: '/cashier/branch',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CashierController::selectBranch
 * @see app/Http/Controllers/CashierController.php:55
 * @route '/cashier/branch'
 */
selectBranch.url = (options?: RouteQueryOptions) => {
    return selectBranch.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CashierController::selectBranch
 * @see app/Http/Controllers/CashierController.php:55
 * @route '/cashier/branch'
 */
selectBranch.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: selectBranch.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\CashierController::selectBranch
 * @see app/Http/Controllers/CashierController.php:55
 * @route '/cashier/branch'
 */
    const selectBranchForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: selectBranch.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\CashierController::selectBranch
 * @see app/Http/Controllers/CashierController.php:55
 * @route '/cashier/branch'
 */
        selectBranchForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: selectBranch.url(options),
            method: 'post',
        })
    
    selectBranch.form = selectBranchForm
/**
* @see \App\Http\Controllers\CashierController::clearBranch
 * @see app/Http/Controllers/CashierController.php:67
 * @route '/cashier/branch'
 */
export const clearBranch = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: clearBranch.url(options),
    method: 'delete',
})

clearBranch.definition = {
    methods: ["delete"],
    url: '/cashier/branch',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\CashierController::clearBranch
 * @see app/Http/Controllers/CashierController.php:67
 * @route '/cashier/branch'
 */
clearBranch.url = (options?: RouteQueryOptions) => {
    return clearBranch.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CashierController::clearBranch
 * @see app/Http/Controllers/CashierController.php:67
 * @route '/cashier/branch'
 */
clearBranch.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: clearBranch.url(options),
    method: 'delete',
})

    /**
* @see \App\Http\Controllers\CashierController::clearBranch
 * @see app/Http/Controllers/CashierController.php:67
 * @route '/cashier/branch'
 */
    const clearBranchForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: clearBranch.url({
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'DELETE',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\CashierController::clearBranch
 * @see app/Http/Controllers/CashierController.php:67
 * @route '/cashier/branch'
 */
        clearBranchForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: clearBranch.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'DELETE',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    clearBranch.form = clearBranchForm
/**
* @see \App\Http\Controllers\CashierController::updateStatus
 * @see app/Http/Controllers/CashierController.php:79
 * @route '/cashier/orders/{order}/status'
 */
export const updateStatus = (args: { order: number | { id: number } } | [order: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: updateStatus.url(args, options),
    method: 'patch',
})

updateStatus.definition = {
    methods: ["patch"],
    url: '/cashier/orders/{order}/status',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\CashierController::updateStatus
 * @see app/Http/Controllers/CashierController.php:79
 * @route '/cashier/orders/{order}/status'
 */
updateStatus.url = (args: { order: number | { id: number } } | [order: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return updateStatus.definition.url
            .replace('{order}', parsedArgs.order.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\CashierController::updateStatus
 * @see app/Http/Controllers/CashierController.php:79
 * @route '/cashier/orders/{order}/status'
 */
updateStatus.patch = (args: { order: number | { id: number } } | [order: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: updateStatus.url(args, options),
    method: 'patch',
})

    /**
* @see \App\Http\Controllers\CashierController::updateStatus
 * @see app/Http/Controllers/CashierController.php:79
 * @route '/cashier/orders/{order}/status'
 */
    const updateStatusForm = (args: { order: number | { id: number } } | [order: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: updateStatus.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'PATCH',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\CashierController::updateStatus
 * @see app/Http/Controllers/CashierController.php:79
 * @route '/cashier/orders/{order}/status'
 */
        updateStatusForm.patch = (args: { order: number | { id: number } } | [order: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: updateStatus.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'PATCH',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    updateStatus.form = updateStatusForm
const CashierController = { index, selectBranch, clearBranch, updateStatus }

export default CashierController