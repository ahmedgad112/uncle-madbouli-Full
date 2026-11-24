import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\OrderDispatchController::assignBranch
 * @see app/Http/Controllers/OrderDispatchController.php:13
 * @route '/orders/{order}/assign-branch'
 */
export const assignBranch = (args: { order: number | { id: number } } | [order: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: assignBranch.url(args, options),
    method: 'patch',
})

assignBranch.definition = {
    methods: ["patch"],
    url: '/orders/{order}/assign-branch',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\OrderDispatchController::assignBranch
 * @see app/Http/Controllers/OrderDispatchController.php:13
 * @route '/orders/{order}/assign-branch'
 */
assignBranch.url = (args: { order: number | { id: number } } | [order: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return assignBranch.definition.url
            .replace('{order}', parsedArgs.order.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\OrderDispatchController::assignBranch
 * @see app/Http/Controllers/OrderDispatchController.php:13
 * @route '/orders/{order}/assign-branch'
 */
assignBranch.patch = (args: { order: number | { id: number } } | [order: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: assignBranch.url(args, options),
    method: 'patch',
})

    /**
* @see \App\Http\Controllers\OrderDispatchController::assignBranch
 * @see app/Http/Controllers/OrderDispatchController.php:13
 * @route '/orders/{order}/assign-branch'
 */
    const assignBranchForm = (args: { order: number | { id: number } } | [order: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: assignBranch.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'PATCH',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\OrderDispatchController::assignBranch
 * @see app/Http/Controllers/OrderDispatchController.php:13
 * @route '/orders/{order}/assign-branch'
 */
        assignBranchForm.patch = (args: { order: number | { id: number } } | [order: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: assignBranch.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'PATCH',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    assignBranch.form = assignBranchForm
const orders = {
    assignBranch: Object.assign(assignBranch, assignBranch),
}

export default orders